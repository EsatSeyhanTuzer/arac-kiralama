<?php
/**
 * dashboard.php – Ana yönetim paneli.
 * Tüm istatistikler data/araclar.json dosyasından her istekte yeniden hesaplanır.
 */
require_once __DIR__ . '/config/config.php';
require_login();

$loadError = null;
$vehicles  = [];
try {
    $vehicles = vehicles_all();
} catch (StorageException $ex) {
    $loadError = $ex->getMessage();
}

$stats  = vehicle_stats($vehicles);
$recent = recent_vehicles($vehicles, 5);
$total  = $stats['total'];

// Durum dağılımı (yüzde) – çubuk grafik ve liste için
$distribution = [
    ['label' => 'Müsait',  'count' => $stats['Müsait'],  'class' => 'available'],
    ['label' => 'Kirada',  'count' => $stats['Kirada'],  'class' => 'rented'],
    ['label' => 'Bakımda', 'count' => $stats['Bakımda'], 'class' => 'maintenance'],
];
foreach ($distribution as $i => $d) {
    $distribution[$i]['pct'] = $total > 0 ? ($d['count'] / $total) * 100 : 0;
}

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<?php if ($loadError): ?>
    <div class="flash flash-error"><span><?= e($loadError) ?></span></div>
<?php endif; ?>

<section class="stat-grid" aria-label="Araç özeti">
    <div class="stat-card s-total">
        <p class="stat-label">Toplam araç</p>
        <p class="stat-value"><?= e($stats['total']) ?></p>
    </div>
    <div class="stat-card s-available">
        <p class="stat-label">Müsait (kiralanabilir)</p>
        <p class="stat-value"><?= e($stats['Müsait']) ?></p>
    </div>
    <div class="stat-card s-rented">
        <p class="stat-label">Kirada</p>
        <p class="stat-value"><?= e($stats['Kirada']) ?></p>
    </div>
    <div class="stat-card s-maintenance">
        <p class="stat-label">Bakımda</p>
        <p class="stat-value"><?= e($stats['Bakımda']) ?></p>
    </div>
</section>

<section class="dash-grid">
    <div class="card">
        <header class="card-head"><h2>Günlük kiralama değeri</h2></header>
        <ul class="kv-list">
            <li class="total"><span>Tüm araçlar (günlük toplam)</span><span><?= e(money($stats['fleet_value'])) ?></span></li>
            <li><span>Kiradaki araçlar</span><span><?= e(money($stats['rented_income'])) ?></span></li>
            <li><span>Müsait araçlar</span><span><?= e(money($stats['available_value'])) ?></span></li>
        </ul>
    </div>

    <div class="card">
        <header class="card-head"><h2>Araç durumları</h2></header>
        <?php if ($total === 0): ?>
            <p class="empty-inline">Henüz araç eklenmedi.</p>
        <?php else: ?>
            <div class="stack-bar" role="img" aria-label="Araç durumlarının dağılımı">
                <?php foreach ($distribution as $d): if ($d['count'] > 0): ?>
                    <span class="seg-<?= e($d['class']) ?>" style="width: <?= e(number_format($d['pct'], 2, '.', '')) ?>%"
                          title="<?= e($d['label'] . ': ' . $d['count']) ?>"></span>
                <?php endif; endforeach; ?>
            </div>
            <ul class="dist-list">
                <?php foreach ($distribution as $d): ?>
                    <li>
                        <span class="sw seg-<?= e($d['class']) ?>"></span>
                        <span><?= e($d['label']) ?></span>
                        <span class="cnt"><?= e($d['count']) ?></span>
                        <span class="pct">%<?= e(number_format($d['pct'], 0)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<section class="card">
    <header class="card-head">
        <h2>Son eklenen araçlar</h2>
        <a href="vehicles.php" class="btn btn-ghost btn-sm">Tüm araçlar</a>
    </header>

    <?php if (!$recent): ?>
        <div class="empty-state compact">
            <h3>Henüz araç eklenmedi</h3>
            <p>İlk aracı ekleyerek başlayabilirsiniz.</p>
            <a href="vehicle-add.php" class="btn btn-primary">Yeni araç ekle</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table responsive-table">
                <thead>
                <tr><th>Araç</th><th>Plaka</th><th>Eklenme</th><th class="num">Günlük fiyat</th><th>Durum</th></tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $v): ?>
                    <tr>
                        <td data-label="Araç">
                            <div class="vehicle-cell">
                                <img class="thumb" src="<?= e(vehicle_image($v)) ?>" alt="" loading="lazy"
                                     referrerpolicy="no-referrer" data-fallback-img>
                                <div>
                                    <a href="vehicle-edit.php?id=<?= e(urlencode($v['id'])) ?>"><strong><?= e($v['marka'] . ' ' . $v['model']) ?></strong></a>
                                    <small><?= e($v['yil']) ?> · <?= e($v['yakit']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td data-label="Plaka"><span class="plate"><?= e($v['plaka']) ?></span></td>
                        <td data-label="Eklenme"><?= e(format_date($v['created_at'] ?? null)) ?></td>
                        <td data-label="Günlük fiyat" class="num"><?= e(money((float) $v['fiyat'])) ?></td>
                        <td data-label="Durum"><span class="badge badge-<?= e(status_class($v['durum'])) ?>"><?= e($v['durum']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
