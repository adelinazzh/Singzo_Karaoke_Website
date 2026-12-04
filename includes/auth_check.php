<?php

require_once __DIR__ . '/functions.php';
startAppSession();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    setFlash('auth_error', 'Silakan masuk dengan akun pelanggan untuk melanjutkan.');
    redirectTo('auth/login.php');
}
