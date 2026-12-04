<?php

require_once __DIR__ . '/functions.php';
startAppSession();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    setFlash('auth_error', 'Silakan masuk menggunakan akun admin.');
    redirectTo('auth/admin_login.php');
}
