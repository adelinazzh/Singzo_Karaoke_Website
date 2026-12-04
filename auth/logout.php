<?php

require_once __DIR__ . '/../includes/functions.php';
startAppSession();

$destination = isset($_SESSION['role']) && $_SESSION['role'] === 'admin'
    ? 'auth/admin_login.php'
    : 'auth/login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isValidCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    setFlash('auth_error', 'Permintaan keluar tidak valid. Silakan coba kembali.');
    redirectTo($destination);
}

$cookieParams = session_get_cookie_params();
if (ini_get('session.use_cookies')) {
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(session_name(), '', time() - 42000, $cookieParams['path'], $cookieParams['domain'], $secure, true);
}

$_SESSION = array();
session_destroy();

redirectTo($destination);
