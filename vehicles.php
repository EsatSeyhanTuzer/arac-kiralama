<?php
/**
 * vehicles.php – Araç listesi (READ) + arama + durum filtresi.
 * Arama ve filtre GET parametreleriyle sunucuda (PHP) yapılır.
 */
require_once __DIR__ . '/config/config.php';
require_login();

$loadError = null;
$all       = [];
try {
    $all = vehicles_all();
} catch (StorageException $ex) {
    $loadError = $ex->getMessage();
}

// --- Arama & filtre parametreleri ------------------------------------------
$q      = is_string($_GET['q'] ?? '') ? trim($_GET['q'] ?? '') : '';
$status = is_string($_GET['status'] ?? '') ? trim($_GET['status'] ?? '') : '';
if ($status !== '' && !in_array($status, STATUS_OPTIONS, true)) {
    $status = '';   // Geçersiz filtre değeri yok sayılır
}

$filtered = array_values(array_filter($all, function (array $v) use ($q, $status): bool {
    if ($status !== '' && ($v['durum'] ?? '') !== $status) {
        return false;
    }
    if ($q === '') {
        return true;
    }
    // Marka, model, "marka model" birleşimi veya plakada arar (Türkçe karakter ve büyük/küçük harf duyarsız)
    $needle   = fold_text($q);
    $haystack = fold_text(($v['marka'] ?? '') . ' ' . ($v['model'] ?? '') . ' ' . ($v['plaka'] ?? ''));
    $plateHay = fold_text(normalize_plate((string) ($v['plaka'] ?? '')));
    $plateNeedle = fold_text(normalize_plate($q));
    return str_contains($haystack, $needle)
        || ($plateNeedle !== '' && str_contains($plateHay, $plateNeedle));
}));

// En yeni eklenen en üstte
usort($filtered, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

$isFiltering = ($q !== '' || $status !== '');

$pageTitle  = 'Araçlar';
$activePage = 'vehicles';
require __DIR__ . '/includes/header.php';
?>

<?php if ($loadError): ?>
    <div class="flash flash-error"><span><?= e($loadError) ?></span></div>
<?php endif; ?>

<section class="card">
    <header class="card-head wrap">
        <div>
            <h2>Araçlar</h2>
            <p class="muted">
                <?php if ($isFiltering): ?>
                    <?= e(count($filtered)) ?> sonuç gösteriliyor (toplam <?= e(count($all)) ?> araç)
                <?php else: ?>
                    Toplam <?= e(count($all)) ?> araç kayıtlı
                <?php endif; ?>
            </p>
        </div>
        <a href="vehicle-add.php" class="btn btn-primary">Yeni araç ekle</a>
    </header>

    <form method="get" action="vehicles.php" class="toolbar" data-filter-form>
        <div class="input-icon grow">
            <?= icon('search', 16) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Marka, model veya plaka ara…"
                   aria-label="Araç ara" autocomplete="off">
        </div>
        <div class="select-wrap">
            <select name="status" aria-label="Duruma göre filtrele" data-auto-submit>
                <option value="">Tüm durumlar</option>
                <?php foreach (STATUS_OPTIONS as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= $status === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Filtrele</button>
        <?php if ($isFiltering): ?>
            <a href="vehicles.php" class="btn btn-ghost">Temizle</a>
        <?php endif; ?>
    </form>

    <?php if (!$all): ?>
        <div class="empty-state">
            <h3>Henüz araç eklenmedi</h3>
            <p>Kayıtlı araç yok. İlk aracı ekleyerek başlayabilirsiniz.</p>
            <a href="vehicle-add.php" class="btn btn-primary">İlk aracı ekle</a>
        </div>
    <?php elseif (!$filtered): ?>
        <div class="empty-state">
            <h3>Arama sonucu bulunamadı</h3>
            <p>Bu kriterlere uyan araç yok. Aramayı değiştirin ya da filtreleri temizleyin.</p>
            <a href="vehicles.php" class="btn btn-secondary">Filtreleri temizle</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table responsive-table">
                <thead>
                <tr>
                    <th>Araç</th>
                    <th>Plaka</th>
                    <th>Yakıt</th>
                    <th>Vites</th>
                    <th class="num">Günlük fiyat</th>
                    <th>Durum</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($filtered as $v): ?>
                    <tr>
                        <td data-label="Araç">
                            <div class="vehicle-cell">
                                <img class="thumb" src="<?= e(vehicle_image($v)) ?>" alt="<?= e($v['marka'] . ' ' . $v['model']) ?>"
                                     loading="lazy" referrerpolicy="no-referrer" data-fallback-img>
                                <div>
                                    <strong><?= e($v['marka'] . ' ' . $v['model']) ?></strong>
                                    <small><?= e($v['yil']) ?> model</small>
                                </div>
                            </div>
                        </td>
                        <td data-label="Plaka"><span class="plate"><?= e($v['plaka']) ?></span></td>
                        <td data-label="Yakıt"><?= e($v['yakit']) ?></td>
                        <td data-label="Vites"><?= e($v['vites']) ?></td>
                        <td data-label="Günlük fiyat" class="num"><strong><?= e(money((float) $v['fiyat'])) ?></strong></td>
                        <td data-label="Durum"><span class="badge badge-<?= e(status_class($v['durum'])) ?>"><?= e($v['durum']) ?></span></td>
                        <td data-label="İşlemler" class="actions-col">
                            <div class="row-actions">
                                <a href="vehicle-edit.php?id=<?= e(urlencode($v['id'])) ?>" class="link-btn">Düzenle</a>
                                <!-- Silme: POST + CSRF. JavaScript açıksa önce onay penceresi çıkar. -->
                                <form method="post" action="vehicle-delete.php" data-delete-form
                                      data-name="<?= e($v['marka'] . ' ' . $v['model'] . ' (' . $v['plaka'] . ')') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($v['id']) ?>">
                                    <button type="submit" class="link-btn danger">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Silme onay penceresi (JavaScript tarafından açılır) -->
<div class="modal" id="delete-modal" hidden>
    <div class="modal-backdrop" data-modal-close></div>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="delete-title">
        <h3 id="delete-title">Aracı sil</h3>
        <p><strong data-modal-name></strong> silinecek. Bu işlem geri alınamaz.</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" data-modal-close>İptal</button>
            <button type="button" class="btn btn-danger" data-modal-confirm>Sil</button>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
