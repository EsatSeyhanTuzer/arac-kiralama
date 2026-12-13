<?php
/**
 * logout.php – Oturumu kapatır.
 * Yalnızca POST + CSRF belirteci ile çalışır (başka bir sitenin <img src> ile sizi çıkış yaptırmasını engeller).
 */
require_once __DIR__ . '/config/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_valid($_POST['csrf_token'] ?? null)) {
    auth_logout_silent();
    flash('success', 'Başarıyla çıkış yaptınız.');
    redirect('login.php');
}

// Geçersiz istek: girişliyse panele, değilse girişe gönder
redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
