<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('user/profile.php');
}

if (!isValidCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    setFlash('profile_errors', array('Sesi formulir tidak valid. Silakan coba kembali.'));
    redirectTo('user/profile.php');
}

$name = isset($_POST['nama_lengkap']) && is_string($_POST['nama_lengkap']) ? trim($_POST['nama_lengkap']) : '';
$email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['no_telepon']) && is_string($_POST['no_telepon']) ? trim($_POST['no_telepon']) : '';
$currentPassword = isset($_POST['password_current']) && is_string($_POST['password_current']) ? $_POST['password_current'] : '';
$newPassword = isset($_POST['password_new']) && is_string($_POST['password_new']) ? $_POST['password_new'] : '';
$passwordConfirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
$errors = array();

if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
    $errors[] = 'Nama lengkap wajib diisi dan maksimal 100 karakter.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = 'Masukkan alamat email yang valid, maksimal 100 karakter.';
}
if (!preg_match('/^(08[0-9]{8,12}|\+62[0-9]{8,12})$/', $phone)) {
    $errors[] = 'Nomor telepon harus 10-14 digit dan diawali 08 atau +62.';
}
if ($newPassword !== '' || $passwordConfirm !== '' || $currentPassword !== '') {
    if ($currentPassword === '') {
        $errors[] = 'Masukkan password saat ini untuk mengubah password.';
    }
    if (strlen($newPassword) < 8) {
        $errors[] = 'Password baru harus memiliki minimal 8 karakter.';
    }
    if ($newPassword !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password baru tidak sama.';
    }
}

try {
    if (!$errors) {
        $userStatement = $pdo->prepare(
            'SELECT password FROM customers WHERE id_user = :id_user LIMIT 1'
        );
        $userStatement->execute(array(':id_user' => (int) $_SESSION['user_id']));
        $storedPassword = $userStatement->fetchColumn();
        if ($storedPassword === false) {
            $errors[] = 'Akun pelanggan tidak ditemukan.';
        } elseif ($newPassword !== '' && !password_verify($currentPassword, $storedPassword)) {
            $errors[] = 'Password saat ini tidak sesuai.';
        }
    }

    if (!$errors) {
        $emailCheck = $pdo->prepare(
            'SELECT COUNT(*) FROM customers
             WHERE email = :email AND id_user <> :id_user'
        );
        $emailCheck->execute(array(
            ':email' => $email,
            ':id_user' => (int) $_SESSION['user_id']
        ));
        $adminEmailCheck = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE email = :email');
        $adminEmailCheck->execute(array(':email' => $email));
        if ((int) $emailCheck->fetchColumn() + (int) $adminEmailCheck->fetchColumn() > 0) {
            $errors[] = 'Email tersebut sudah digunakan oleh akun lain.';
        }
    }

    if (!$errors) {
        $sql = 'UPDATE customers
                SET nama_lengkap = :nama_lengkap, email = :email, no_telepon = :no_telepon';
        $parameters = array(
            ':nama_lengkap' => $name,
            ':email' => $email,
            ':no_telepon' => $phone,
            ':id_user' => (int) $_SESSION['user_id']
        );
        if ($newPassword !== '') {
            $sql .= ', password = :password';
            $parameters[':password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id_user = :id_user';
        $updateStatement = $pdo->prepare($sql);
        $updateStatement->execute($parameters);

        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        setFlash('profile_notice', 'Profil berhasil diperbarui.');
        redirectTo('user/profile.php');
    }
} catch (PDOException $exception) {
    error_log('Gagal menyimpan profil pelanggan: ' . $exception->getMessage());
    $errors[] = 'Profil belum dapat disimpan. Periksa kembali data dan coba lagi.';
}

setFlash('profile_errors', $errors);
setFlash('profile_old', array(
    'nama_lengkap' => $name,
    'email' => $email,
    'no_telepon' => $phone
));
redirectTo('user/profile.php');
