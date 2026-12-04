<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('user/booking.php');
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$reservationId = isset($_POST['id_reservation']) && is_scalar($_POST['id_reservation'])
    ? filter_var($_POST['id_reservation'], FILTER_VALIDATE_INT)
    : false;
$detailUrl = $reservationId && $reservationId > 0
    ? 'user/reservation_detail.php?id_reservation=' . (int) $reservationId
    : 'user/my_reservations.php';

if (!isValidCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    setFlash($action === 'cancel' ? 'reservation_notice' : 'booking_error', 'Sesi formulir tidak valid. Silakan coba kembali.');
    redirectTo($action === 'cancel' ? $detailUrl : 'user/booking.php');
}

if ($action === 'preview') {
    $roomId = isset($_POST['id_room']) && is_scalar($_POST['id_room'])
        ? filter_var($_POST['id_room'], FILTER_VALIDATE_INT)
        : false;
    $input = array(
        'id_room' => $roomId,
        'tanggal_reservasi' => isset($_POST['tanggal_reservasi']) && is_string($_POST['tanggal_reservasi']) ? $_POST['tanggal_reservasi'] : '',
        'jam_mulai' => isset($_POST['jam_mulai']) && is_string($_POST['jam_mulai']) ? $_POST['jam_mulai'] : '',
        'durasi_jam' => isset($_POST['durasi_jam']) && is_scalar($_POST['durasi_jam']) ? $_POST['durasi_jam'] : '',
        'jumlah_orang' => isset($_POST['jumlah_orang']) && is_scalar($_POST['jumlah_orang']) ? $_POST['jumlah_orang'] : '',
        'catatan_user' => isset($_POST['catatan_user']) && is_string($_POST['catatan_user']) ? $_POST['catatan_user'] : ''
    );
    $room = null;

    if ($roomId && $roomId > 0) {
        try {
            $roomStatement = $pdo->prepare(
                "SELECT id_room, harga_per_jam, status, kapasitas_max
                 FROM rooms
                 WHERE id_room = :id_room
                 LIMIT 1"
            );
            $roomStatement->execute(array(':id_room' => $roomId));
            $room = $roomStatement->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            error_log('Gagal memuat ruangan untuk reservasi: ' . $exception->getMessage());
            setFlash('booking_error', 'Form reservasi belum dapat diproses. Silakan coba kembali.');
            redirectTo('user/booking.php');
        }
    }

    $validation = validateReservationFields($room, $input);
    if (!$validation['valid']) {
        setFlash('booking_errors', $validation['errors']);
        setFlash('booking_form_old', $input);
        redirectTo('user/booking.php');
    }

    $_SESSION['booking_draft'] = $validation['data'];
    redirectTo('user/booking_confirmation.php');
}

if ($action === 'confirm') {
    if (!isset($_SESSION['booking_draft']) || !is_array($_SESSION['booking_draft'])) {
        setFlash('booking_error', 'Ringkasan reservasi sudah tidak tersedia. Silakan isi formulir kembali.');
        redirectTo('user/booking.php');
    }

    $result = buatReservasi($pdo, (int) $_SESSION['user_id'], $_SESSION['booking_draft']);
    if ($result['success']) {
        unset($_SESSION['booking_draft']);
        setFlash('booking_success', $result['reservation']);
        redirectTo('user/booking_confirmation.php');
    }

    if ($result['reason'] === 'price_changed') {
        $_SESSION['booking_draft'] = $result['data'];
        setFlash('booking_notice', $result['message']);
        redirectTo('user/booking_confirmation.php');
    }
    if ($result['reason'] === 'conflict') {
        setFlash('booking_form_old', $_SESSION['booking_draft']);
        setFlash('booking_error', $result['message']);
        redirectTo('user/booking.php');
    }
    if ($result['reason'] === 'invalid') {
        setFlash('booking_form_old', $_SESSION['booking_draft']);
        setFlash('booking_errors', isset($result['errors']) ? $result['errors'] : array($result['message']));
        redirectTo('user/booking.php');
    }

    setFlash('booking_confirmation_error', $result['message']);
    redirectTo('user/booking_confirmation.php');
}

if ($action === 'cancel') {
    if (!$reservationId || $reservationId < 1) {
        setFlash('reservation_notice', 'Data reservasi tidak valid.');
        redirectTo('user/my_reservations.php');
    }

    if (!tandaiKedaluwarsa($pdo)) {
        setFlash('reservation_notice', 'Status reservasi belum dapat diperbarui. Silakan coba kembali.');
        redirectTo($detailUrl);
    }

    try {
        $pdo->beginTransaction();
        $reservationStatement = $pdo->prepare(
            'SELECT id_reservation, status, tanggal_reservasi, jam_mulai
             FROM reservations
             WHERE id_reservation = :id_reservation AND id_user = :id_user
             FOR UPDATE'
        );
        $reservationStatement->execute(array(
            ':id_reservation' => $reservationId,
            ':id_user' => (int) $_SESSION['user_id']
        ));
        $reservation = $reservationStatement->fetch(PDO::FETCH_ASSOC);

        if (!$reservation) {
            $pdo->rollBack();
            setFlash('reservation_notice', 'Reservasi tidak ditemukan.');
            redirectTo('user/my_reservations.php');
        }
        if (!userBolehBatalkan($reservation)) {
            $pdo->rollBack();
            setFlash('reservation_notice', 'Reservasi ini tidak dapat dibatalkan sesuai aturan pembatalan.');
            redirectTo($detailUrl);
        }

        $updateStatement = $pdo->prepare(
            "UPDATE reservations
             SET status = :status_baru, status_diubah_pada = NOW()
             WHERE id_reservation = :id_reservation
               AND id_user = :id_user
               AND status = :status_lama"
        );
        $updateStatement->execute(array(
            ':status_baru' => 'dibatalkan',
            ':id_reservation' => $reservationId,
            ':id_user' => (int) $_SESSION['user_id'],
            ':status_lama' => $reservation['status']
        ));
        if ($updateStatement->rowCount() !== 1) {
            $pdo->rollBack();
            setFlash('reservation_notice', 'Status reservasi berubah. Muat ulang detail sebelum mencoba kembali.');
            redirectTo($detailUrl);
        }

        $pdo->commit();
        setFlash('reservation_notice', 'Reservasi berhasil dibatalkan.');
        redirectTo($detailUrl);
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal membatalkan reservasi pelanggan: ' . $exception->getMessage());
        setFlash('reservation_notice', 'Reservasi belum dapat dibatalkan. Silakan coba kembali.');
        redirectTo($detailUrl);
    }
}

setFlash('booking_error', 'Aksi reservasi tidak dikenali.');
redirectTo('user/booking.php');
