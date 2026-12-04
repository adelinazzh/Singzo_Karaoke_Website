<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
startAppSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('auth/login.php');
}

$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$destination = $action === 'register' ? 'auth/register.php' : ($action === 'admin_login' ? 'auth/admin_login.php' : 'auth/login.php');

if (!isValidCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    if ($action === 'register') {
        setFlash('register_errors', array('Sesi formulir sudah tidak berlaku. Silakan coba kembali.'));
    } else {
        setFlash('auth_error', 'Sesi formulir sudah tidak berlaku. Silakan coba kembali.');
    }
    redirectTo($destination);
}

$email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';

if ($action === 'register') {
    $name = isset($_POST['nama_lengkap']) && is_string($_POST['nama_lengkap']) ? trim($_POST['nama_lengkap']) : '';
    $phone = isset($_POST['no_telepon']) && is_string($_POST['no_telepon']) ? trim($_POST['no_telepon']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $passwordConfirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
    $errors = array();

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Nama lengkap wajib diisi dan maksimal 100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (!preg_match('/^(08[0-9]{8,12}|\+62[0-9]{8,12})$/', $phone)) {
        $errors[] = 'Nomor telepon harus 10-14 digit dan diawali 08 atau +62.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password harus memiliki minimal 8 karakter.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        try {
            $emailStatement = $pdo->prepare(
                'SELECT email FROM customers WHERE email = :customer_email
                 UNION
                 SELECT email FROM admins WHERE email = :admin_email
                 LIMIT 1'
            );
            $emailStatement->execute(array(':customer_email' => $email, ':admin_email' => $email));
            if ($emailStatement->fetchColumn()) {
                $errors[] = 'Email tersebut sudah terdaftar. Silakan gunakan email lain.';
            } else {
                $insertStatement = $pdo->prepare(
                    'INSERT INTO customers (nama_lengkap, email, no_telepon, password)
                     VALUES (:nama, :email, :telepon, :password)'
                );
                $insertStatement->execute(array(
                    ':nama' => $name,
                    ':email' => $email,
                    ':telepon' => $phone,
                    ':password' => password_hash($password, PASSWORD_DEFAULT)
                ));
            }
        } catch (PDOException $exception) {
            error_log('Gagal mendaftarkan akun pelanggan: ' . $exception->getMessage());
            $errors[] = 'Pendaftaran belum dapat diproses. Silakan coba kembali.';
        }
    }

    if ($errors) {
        setFlash('register_errors', $errors);
        setFlash('register_old', array(
            'nama_lengkap' => $name,
            'email' => $email,
            'no_telepon' => $phone
        ));
        redirectTo('auth/register.php');
    }

    setFlash('auth_success', 'Pendaftaran berhasil. Silakan login dengan akun yang baru dibuat.');
    redirectTo('auth/login.php');
}

if ($action === 'login' || $action === 'admin_login') {
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $isAdmin = $action === 'admin_login';
    $requiredRole = $isAdmin ? 'admin' : 'user';
    $destination = $action === 'admin_login' ? 'auth/admin_login.php' : 'auth/login.php';

    try {
        $accountStatement = $pdo->prepare($isAdmin
            ? 'SELECT id_admin AS account_id, nama_lengkap, email, password FROM admins WHERE email = :email LIMIT 1'
            : 'SELECT id_user AS account_id, nama_lengkap, email, password FROM customers WHERE email = :email LIMIT 1'
        );
        $accountStatement->execute(array(':email' => $email));
        $account = $accountStatement->fetch(PDO::FETCH_ASSOC);

        if (!$account || !password_verify($password, $account['password'])) {
            setFlash('auth_error', 'Email atau password salah.');
            setFlash('login_email', $email);
            redirectTo($destination);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $account['account_id'];
        $_SESSION['user_name'] = $account['nama_lengkap'];
        $_SESSION['user_email'] = $account['email'];
        $_SESSION['role'] = $requiredRole;

        redirectTo($isAdmin ? 'admin/dashboard.php' : 'user/dashboard.php');
    } catch (PDOException $exception) {
        error_log('Gagal memproses login SINGZO: ' . $exception->getMessage());
        setFlash('auth_error', 'Login belum dapat diproses. Silakan coba kembali.');
        setFlash('login_email', $email);
        redirectTo($destination);
    }
}

redirectTo('auth/login.php');
