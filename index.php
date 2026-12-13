<?php
/**
 * index.php – Giriş noktası.
 * Oturum açıksa dashboard'a, değilse giriş ekranına yönlendirir.
 */
require_once __DIR__ . '/config/config.php';

redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
