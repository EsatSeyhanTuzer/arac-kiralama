<?php
/**
 * vehicle-delete.php – Araç silme (DELETE).
 * Yalnızca POST + geçerli CSRF belirteci + açık oturum ile çalışır.
 * Sayfa göstermez; işlem sonunda mesajla listeye yönlendirir.
 */
require_once __DIR__ . '/config/config.php';

// Sunucu tarafı oturum kontrolü: giriş yoksa veri değiştirilemez.
require_login();
require_post_with_csrf('vehicles.php');

$id = is_string($_POST['id'] ?? '') ? trim($_POST['id'] ?? '') : '';
if ($id === '') {
    flash('error', 'Silinecek araç belirtilmedi.');
    redirect('vehicles.php');
}

try {
    $deleted = vehicle_delete($id);
    flash('success', $deleted['marka'] . ' ' . $deleted['model'] . ' (' . $deleted['plaka'] . ') başarıyla silindi.');
} catch (StorageException $ex) {
    flash('error', 'Araç silinemedi: ' . $ex->getMessage());
}

redirect('vehicles.php');
