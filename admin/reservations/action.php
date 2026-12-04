<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('admin/reservations/index.php');
}

$reservationId = isset($_POST['id_reservation']) && is_scalar($_POST['id_reservation'])
    ? filter_var($_POST['id_reservation'], FILTER_VALIDATE_INT)
    : false;
$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$destination = $reservationId && $reservationId > 0
    ? 'admin/reservations/detail.php?id_reservation=' . (int) $reservationId
    : 'admin/reservations/index.php';

if (!isValidCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    setFlash('admin_reservation_notice', array(
        'type' => 'danger',
        'message' => 'Sesi formulir tidak valid. Silakan coba kembali.'
    ));
    redirectTo($destination);
}

if (!$reservationId || $reservationId < 1) {
    setFlash('admin_reservation_notice', array(
        'type' => 'danger',
        'message' => 'Data reservasi tidak valid.'
    ));
    redirectTo('admin/reservations/index.php');
}

$result = ubahStatusReservasiAdmin(
    $pdo,
    $reservationId,
    $action,
    isset($_POST['catatan_admin']) ? $_POST['catatan_admin'] : ''
);
setFlash('admin_reservation_notice', array(
    'type' => $result['success'] ? 'success' : 'danger',
    'message' => $result['message']
));
redirectTo($destination);
