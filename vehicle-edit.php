<?php
/**
 * vehicle-edit.php – Araç düzenleme (UPDATE).
 * GET  ?id=... : mevcut bilgilerle dolu formu gösterir.
 * POST         : doğrular ve AYNI kaydı günceller (yeni araç OLUŞTURMAZ).
 */
require_once __DIR__ . '/config/config.php';
require_login();

$rawId = $_POST['id'] ?? $_GET['id'] ?? '';
$id    = is_string($rawId) ? trim($rawId) : '';

try {
    $vehicle = $id !== '' ? vehicle_find($id) : null;
} catch (StorageException $ex) {
    flash('error', $ex->getMessage());
    redirect('vehicles.php');
}

if ($vehicle === null) {
    flash('error', 'Düzenlenmek istenen araç bulunamadı. Silinmiş olabilir.');
    redirect('vehicles.php');
}

$values = [
    'marka'  => (string) $vehicle['marka'],
    'model'  => (string) $vehicle['model'],
    'yil'    => (string) $vehicle['yil'],
    'plaka'  => (string) $vehicle['plaka'],
    'yakit'  => (string) $vehicle['yakit'],
    'vites'  => (string) $vehicle['vites'],
    'fiyat'  => (string) $vehicle['fiyat'],
    'durum'  => (string) $vehicle['durum'],
    'gorsel' => (string) ($vehicle['gorsel'] ?? ''),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        flash('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen formu yeniden gönderin.');
        redirect('vehicle-edit.php?id=' . urlencode($id));
    }

    [$clean, $errors] = validate_vehicle_input($_POST);
    foreach (array_keys($values) as $key) {
        if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
            $values[$key] = trim((string) $_POST[$key]);
        }
    }

    if (!$errors) {
        try {
            $updated = vehicle_update($id, $clean);
            flash('success', $updated['marka'] . ' ' . $updated['model'] . ' bilgileri güncellendi.');
            redirect('vehicles.php');
        } catch (StorageException $ex) {
            if (str_contains($ex->getMessage(), 'plaka')) {
                $errors['plaka'] = $ex->getMessage();
            } elseif (str_contains($ex->getMessage(), 'bulunamadı')) {
                flash('error', $ex->getMessage());
                redirect('vehicles.php');
            } else {
                flash('error', 'Araç güncellenemedi: ' . $ex->getMessage());
            }
        }
    }
}

$formAction = 'vehicle-edit.php?id=' . urlencode($id);
$submitText = 'Kaydet';
$editing    = true;
$vehicleId  = $id;

$pageTitle  = 'Aracı Düzenle';
$activePage = 'vehicles';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <header class="card-head">
        <div>
            <h2><?= e($vehicle['marka'] . ' ' . $vehicle['model']) ?></h2>
            <p class="muted">
                Eklenme: <?= e(format_date($vehicle['created_at'] ?? null)) ?>
                · Son güncelleme: <?= e(format_date($vehicle['updated_at'] ?? null)) ?>
            </p>
        </div>
        <span class="badge badge-<?= e(status_class($vehicle['durum'])) ?>"><?= e($vehicle['durum']) ?></span>
    </header>
    <?php require __DIR__ . '/includes/vehicle-form.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
