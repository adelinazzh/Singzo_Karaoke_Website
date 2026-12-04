<?php

$dbHost = 'localhost';
$dbName = 'singzo_karaoke_db';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4',
        $dbUser,
        $dbPass,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'"
        )
    );
} catch (PDOException $exception) {
    error_log('Koneksi database SINGZO gagal: ' . $exception->getMessage());
    throw new RuntimeException('Koneksi database belum tersedia. Periksa konfigurasi dan layanan MySQL.');
}
