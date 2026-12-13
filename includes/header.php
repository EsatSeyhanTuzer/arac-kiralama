<?php
/**
 * includes/header.php
 * Ortak sayfa başı. Sayfalar şu değişkenleri tanımlayabilir:
 *   $pageTitle   : sekme ve üst bar başlığı
 *   $activePage  : sidebar'da aktif menü (dashboard | vehicles | vehicle-add)
 *   $bareLayout  : true ise sidebar/topbar çizilmez (giriş sayfası için)
 */
$pageTitle  = $pageTitle  ?? 'Yönetim Paneli';
$activePage = $activePage ?? '';
$bareLayout = $bareLayout ?? false;
$user       = current_user();
$initials   = mb_strtoupper(mb_substr($user['full_name'] !== '' ? $user['full_name'] : $user['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="tr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <meta name="theme-color" content="#192E51">
    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <!-- Varsayılan tema koyudur. Kullanıcı açık temayı seçtiyse sayfa çizilmeden ÖNCE localStorage'dan okunur (yanıp sönmeyi engeller). -->
    <script>
        (function () {
            try {
                var t = localStorage.getItem('seyhanrent_theme');
                if (t === 'dark' || t === 'light') {
                    document.documentElement.setAttribute('data-theme', t);
                }
            } catch (e) { /* localStorage kapalıysa varsayılan koyu tema */ }
        })();
    </script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $bareLayout ? 'auth-body' : 'app-body' ?>">
<?php if (!$bareLayout): ?>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn menu-toggle" data-sidebar-toggle aria-label="Menüyü aç/kapat">
                    <?= icon('menu') ?>
                </button>
                <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            </div>
            <div class="topbar-right">
                <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Temayı değiştir" title="Karanlık / Aydınlık tema">
                    <span class="theme-icon-light"><?= icon('moon') ?></span>
                    <span class="theme-icon-dark"><?= icon('sun') ?></span>
                </button>
                <div class="profile" data-profile>
                    <button type="button" class="profile-btn" data-profile-toggle aria-haspopup="true" aria-expanded="false">
                        <span class="avatar"><?= e($initials) ?></span>
                        <span class="profile-info">
                            <strong><?= e($user['full_name']) ?></strong>
                            <small><?= e($user['role']) ?></small>
                        </span>
                        <?= icon('chevron', 14, 'chev') ?>
                    </button>
                    <div class="profile-menu" role="menu">
                        <div class="profile-menu-head">
                            <strong><?= e($user['full_name']) ?></strong>
                            <small>@<?= e($user['username']) ?></small>
                        </div>
                        <form action="logout.php" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="profile-menu-item danger" role="menuitem">
                                <?= icon('logout', 18) ?> Çıkış Yap
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
<?php endif; ?>
            <?php
            // Flash mesajları (başarılı / hata / uyarı) – otomatik kapanır
            $flashes = take_flashes();
            if ($flashes): ?>
                <div class="flash-stack" role="status" aria-live="polite">
                    <?php foreach ($flashes as $f):
                        $type = in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info';
                        $ic   = ['success' => 'check', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'][$type];
                        ?>
                        <div class="flash flash-<?= e($type) ?>" data-flash>
                            <?= icon($ic, 20) ?>
                            <span><?= e($f['message']) ?></span>
                            <button type="button" class="flash-close" data-flash-close aria-label="Kapat"><?= icon('x', 16) ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
