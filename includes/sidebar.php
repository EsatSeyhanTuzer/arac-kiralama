<?php
/**
 * includes/sidebar.php
 * Sol tarafta sabit duran menü. $activePage değişkenine göre aktif öğe vurgulanır.
 */
$menu = [
    ['key' => 'dashboard',   'href' => 'dashboard.php',   'icon' => 'dashboard', 'label' => 'Dashboard'],
    ['key' => 'vehicles',    'href' => 'vehicles.php',    'icon' => 'car',       'label' => 'Araçlar'],
    ['key' => 'vehicle-add', 'href' => 'vehicle-add.php', 'icon' => 'plus',      'label' => 'Yeni Araç Ekle'],
];
?>
<aside class="sidebar" id="sidebar" aria-label="Ana menü">
    <div class="brand">
        <span class="brand-mark"><?= icon('car', 22) ?></span>
        <div class="brand-text"><strong><?= e(APP_NAME) ?></strong></div>
        <button type="button" class="icon-btn sidebar-close" data-sidebar-close aria-label="Menüyü kapat"><?= icon('x') ?></button>
    </div>

    <nav class="nav">
        <?php foreach ($menu as $item): ?>
            <a href="<?= e($item['href']) ?>" class="nav-link<?= $activePage === $item['key'] ? ' active' : '' ?>"
               <?= $activePage === $item['key'] ? 'aria-current="page"' : '' ?>>
                <?= icon($item['icon'], 18) ?>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

</aside>
