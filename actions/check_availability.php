<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

function availabilityResponse($statusCode, $payload)
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

$roomId = isset($_GET['id_room']) && is_scalar($_GET['id_room'])
    ? filter_var($_GET['id_room'], FILTER_VALIDATE_INT)
    : false;
$date = isset($_GET['tanggal']) && is_string($_GET['tanggal']) ? $_GET['tanggal'] : '';

if (!$roomId || $roomId < 1) {
    availabilityResponse(400, array('success' => false, 'message' => 'Ruangan tidak valid.'));
}

$dateError = reservationDateError($date);
if ($dateError !== null) {
    availabilityResponse(400, array('success' => false, 'message' => $dateError));
}

try {
    $roomStatement = $pdo->prepare(
        "SELECT id_room
         FROM rooms
         WHERE id_room = :id_room AND status = :status
         LIMIT 1"
    );
    $roomStatement->execute(array(':id_room' => $roomId, ':status' => 'aktif'));
    if (!$roomStatement->fetch(PDO::FETCH_ASSOC)) {
        availabilityResponse(404, array('success' => false, 'message' => 'Ruangan tidak tersedia.'));
    }

    $reservationStatement = $pdo->prepare(
        "SELECT jam_mulai, jam_selesai
         FROM reservations
         WHERE id_room = :id_room
           AND tanggal_reservasi = :tanggal
           AND status IN ('menunggu', 'dikonfirmasi')
         ORDER BY jam_mulai ASC"
    );
    $reservationStatement->execute(array(':id_room' => $roomId, ':tanggal' => $date));
    $reservations = $reservationStatement->fetchAll(PDO::FETCH_ASSOC);
    $slots = array();

    $openingHour = (int) substr(JAM_BUKA, 0, 2);
    $closingHour = (int) substr(JAM_TUTUP, 0, 2);
    for ($hour = $openingHour; $hour < $closingHour; $hour++) {
        $start = sprintf('%02d:00:00', $hour);
        $end = sprintf('%02d:00:00', $hour + 1);
        $occupied = false;

        foreach ($reservations as $reservation) {
            if ($start < $reservation['jam_selesai'] && $end > $reservation['jam_mulai']) {
                $occupied = true;
                break;
            }
        }

        $startAllowed = !$occupied;
        if ($startAllowed && $date === date('Y-m-d')) {
            $timezone = new DateTimeZone('Asia/Jakarta');
            $now = new DateTime('now', $timezone);
            $earliestStart = clone $now;
            $earliestStart->modify('+' . MIN_JAM_SEBELUM_MULAI . ' hour');
            $requestedStart = new DateTime($date . ' ' . $start, $timezone);
            $startAllowed = $requestedStart >= $earliestStart;
        }

        $slots[] = array(
            'jam_mulai' => substr($start, 0, 5),
            'label_jam' => str_replace(':', '.', substr($start, 0, 5)),
            'occupied' => $occupied,
            'start_allowed' => $startAllowed,
            'status' => $occupied ? 'Terisi' : ($startAllowed ? 'Tersedia' : 'Tidak tersedia')
        );
    }

    availabilityResponse(200, array('success' => true, 'slots' => $slots));
} catch (PDOException $exception) {
    error_log('Gagal memeriksa ketersediaan ruangan: ' . $exception->getMessage());
    availabilityResponse(500, array('success' => false, 'message' => 'Jadwal belum dapat diperiksa. Silakan coba kembali.'));
}
