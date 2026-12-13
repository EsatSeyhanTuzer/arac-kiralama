<?php
/**
 * vehicle-add.php – Yeni araç ekleme (CREATE).
 * GET  : boş formu gösterir.
 * POST : CSRF + oturum kontrolü -> doğrulama -> JSON'a kaydet -> listeye yönlendir.
 */
require_once __DIR__ . '/config/config.php';
require_login();

$values = [
    'marka' => '', 'model' => '', 'yil' => date('Y'), 'plaka' => '', 'yakit' => '',
    'vites' => '', 'fiyat' => '', 'durum' => 'Müsait', 'gorsel' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sunucu tarafında CSRF kontrolü (oturum kontrolü require_login() ile yukarıda yapıldı)
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        $errors['_form'] = 'Güvenlik doğrulaması başarısız (CSRF).';
        flash('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen formu yeniden gönderin.');
    } else {
        [$clean, $errors] = validate_vehicle_input($_POST);
        // Hata olursa kullanıcının yazdıkları formda korunsun
        foreach (array_keys($values) as $key) {
            if (isset($_POST[$key]) && is_scalar($_POST[$key])) {
                $values[$key] = trim((string) $_POST[$key]);
            }
        }

        if (!$errors) {
            try {
                $created = vehicle_create($clean);
                flash('success', $created['marka'] . ' ' . $created['model'] . ' başarıyla eklendi.');
                redirect('vehicles.php');
            } catch (StorageException $ex) {
                // Plaka çakışması gibi iş kuralı hataları ilgili alana yazılır
                if (str_contains($ex->getMessage(), 'plaka')) {
                    $errors['plaka'] = $ex->getMessage();
                } else {
                    flash('error', 'Araç eklenemedi: ' . $ex->getMessage());
                }
            }
        }
    }
}

$formAction = 'vehicle-add.php';
$submitText = 'Kaydet';
$editing    = false;
$vehicleId  = '';

$pageTitle  = 'Yeni Araç Ekle';
$activePage = 'vehicle-add';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <header class="card-head">
        <div>
            <h2>Araç bilgileri</h2>
            <p class="muted"><em class="req">*</em> ile işaretli alanlar zorunludur.</p>
        </div>
    </header>
    <?php require __DIR__ . '/includes/vehicle-form.php'; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
