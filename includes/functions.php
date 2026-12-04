<?php

require_once __DIR__ . '/../config/app.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatRupiah($amount)
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function getRoomFacilities($pdo, $roomId)
{
    $statement = $pdo->prepare(
        'SELECT f.id_facility, f.nama_fasilitas, f.ikon
         FROM facilities f
         INNER JOIN room_facilities rf ON rf.id_facility = f.id_facility
         WHERE rf.id_room = :id_room
         ORDER BY f.id_facility ASC'
    );
    $statement->execute(array(':id_room' => $roomId));

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function reservationDateError($date)
{
    if (!validCalendarDate($date)) {
        return 'Tanggal reservasi tidak valid.';
    }

    $timezone = new DateTimeZone('Asia/Jakarta');
    $selectedDate = new DateTime($date . ' 00:00:00', $timezone);
    $today = new DateTime('today', $timezone);
    $daysAhead = (int) $today->diff($selectedDate)->format('%r%a');

    if ($daysAhead < 0) {
        return 'Tanggal reservasi tidak boleh berada di masa lalu.';
    }
    if ($daysAhead > MAKS_HARI_DI_MUKA) {
        return 'Reservasi hanya dapat dibuat maksimal ' . MAKS_HARI_DI_MUKA . ' hari ke depan.';
    }

    return null;
}

function validCalendarDate($date)
{
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $parts = explode('-', $date);

    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function reservationStartHour($time)
{
    if (!is_string($time) || !preg_match('/^(\d{2}):00$/', $time, $matches)) {
        return false;
    }

    $hour = (int) $matches[1];
    $openingHour = (int) substr(JAM_BUKA, 0, 2);
    $closingHour = (int) substr(JAM_TUTUP, 0, 2);

    return $hour >= $openingHour && $hour < $closingHour ? $hour : false;
}

function validateReservationFields($room, $input)
{
    $errors = array();
    $roomId = isset($input['id_room']) && is_scalar($input['id_room'])
        ? filter_var($input['id_room'], FILTER_VALIDATE_INT)
        : false;
    $date = isset($input['tanggal_reservasi']) && is_string($input['tanggal_reservasi'])
        ? $input['tanggal_reservasi']
        : '';
    $startTime = isset($input['jam_mulai']) && is_string($input['jam_mulai'])
        ? $input['jam_mulai']
        : '';
    $duration = isset($input['durasi_jam']) && is_scalar($input['durasi_jam'])
        ? filter_var($input['durasi_jam'], FILTER_VALIDATE_INT)
        : false;
    $people = isset($input['jumlah_orang']) && is_scalar($input['jumlah_orang'])
        ? filter_var($input['jumlah_orang'], FILTER_VALIDATE_INT)
        : false;
    $invalidNote = isset($input['catatan_user']) && !is_string($input['catatan_user']);
    $note = isset($input['catatan_user']) && is_string($input['catatan_user'])
        ? trim($input['catatan_user'])
        : '';

    if (!$room || !isset($room['id_room']) || (int) $roomId !== (int) $room['id_room']) {
        $errors[] = 'Pilih ruangan yang tersedia.';
    } elseif ($room['status'] !== 'aktif') {
        $errors[] = 'Ruangan ini sedang tidak tersedia untuk reservasi.';
    }

    $dateError = reservationDateError($date);
    if ($dateError !== null) {
        $errors[] = $dateError;
    }

    $startHour = reservationStartHour($startTime);
    if ($startHour === false) {
        $errors[] = 'Jam mulai harus berupa jam bulat antara 10.00 dan 22.00.';
    }
    if (!$duration || !in_array((int) $duration, DURASI_PILIHAN, true)) {
        $errors[] = 'Pilih durasi 1, 2, 3, atau 4 jam.';
    }
    if ($duration && $startHour !== false) {
        $closingHour = (int) substr(JAM_TUTUP, 0, 2);
        if ($startHour + (int) $duration > $closingHour) {
            $errors[] = 'Jam selesai tidak boleh melewati pukul 23.00.';
        }
    }
    if (!$people || $people < 1) {
        $errors[] = 'Jumlah orang wajib berupa bilangan bulat minimal 1.';
    } elseif ($room && isset($room['kapasitas_max']) && $people > (int) $room['kapasitas_max']) {
        $errors[] = 'Jumlah orang melebihi kapasitas maksimum ruangan.';
    }
    if (strlen($note) > 5000) {
        $errors[] = 'Catatan tambahan maksimal 5.000 karakter.';
    }
    if ($invalidNote) {
        $errors[] = 'Format catatan tambahan tidak valid.';
    }

    if (!$errors && $date === date('Y-m-d')) {
        $timezone = new DateTimeZone('Asia/Jakarta');
        $now = new DateTime('now', $timezone);
        $earliestStart = clone $now;
        $earliestStart->modify('+' . MIN_JAM_SEBELUM_MULAI . ' hour');
        $requestedStart = new DateTime($date . ' ' . $startTime . ':00', $timezone);
        if ($requestedStart < $earliestStart) {
            $errors[] = 'Reservasi hari ini harus dimulai minimal ' . MIN_JAM_SEBELUM_MULAI . ' jam dari sekarang.';
        }
    }

    if ($errors) {
        return array('valid' => false, 'errors' => $errors);
    }

    $endHour = $startHour + (int) $duration;
    $pricePerHour = (float) $room['harga_per_jam'];

    return array(
        'valid' => true,
        'errors' => array(),
        'data' => array(
            'id_room' => (int) $room['id_room'],
            'tanggal_reservasi' => $date,
            'jam_mulai' => $startTime,
            'jam_selesai' => sprintf('%02d:00', $endHour),
            'durasi_jam' => (int) $duration,
            'jumlah_orang' => (int) $people,
            'harga_per_jam' => number_format($pricePerHour, 2, '.', ''),
            'total_harga' => number_format($pricePerHour * (int) $duration, 2, '.', ''),
            'catatan_user' => $note
        )
    );
}

function generateBookingCode()
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    $characterCount = strlen($characters);

    for ($index = 0; $index < 6; $index++) {
        $code .= $characters[secureRandomIndex($characterCount)];
    }

    return $code;
}

function secureRandomIndex($upperBound)
{
    if (function_exists('random_int')) {
        return random_int(0, $upperBound - 1);
    }

    $limit = 256 - (256 % $upperBound);
    do {
        $strong = false;
        $byte = openssl_random_pseudo_bytes(1, $strong);
        if ($byte === false || !$strong) {
            throw new RuntimeException('Sumber acak kriptografis tidak tersedia.');
        }
        $value = ord($byte);
    } while ($value >= $limit);

    return $value % $upperBound;
}

function buatReservasi($pdo, $userId, $input)
{
    try {
        $pdo->beginTransaction();

        $roomStatement = $pdo->prepare(
            'SELECT id_room, harga_per_jam, status, kapasitas_max
             FROM rooms
             WHERE id_room = :id_room
             FOR UPDATE'
        );
        $roomStatement->execute(array(':id_room' => isset($input['id_room']) ? $input['id_room'] : 0));
        $room = $roomStatement->fetch(PDO::FETCH_ASSOC);

        if (!$room) {
            $pdo->rollBack();
            return array('success' => false, 'reason' => 'invalid', 'message' => 'Ruangan tidak ditemukan.');
        }
        if ($room['status'] !== 'aktif') {
            $pdo->rollBack();
            return array('success' => false, 'reason' => 'invalid', 'message' => 'Ruangan ini sedang tidak tersedia untuk reservasi.');
        }

        $validation = validateReservationFields($room, $input);
        if (!$validation['valid']) {
            $pdo->rollBack();
            return array(
                'success' => false,
                'reason' => 'invalid',
                'message' => implode(' ', $validation['errors']),
                'errors' => $validation['errors']
            );
        }
        $reservation = $validation['data'];

        if (isset($input['harga_per_jam'])
            && (float) $input['harga_per_jam'] !== (float) $reservation['harga_per_jam']) {
            $pdo->rollBack();
            return array(
                'success' => false,
                'reason' => 'price_changed',
                'message' => 'Harga ruangan berubah. Periksa kembali ringkasan reservasi.',
                'data' => $reservation
            );
        }

        $conflictStatement = $pdo->prepare(
            "SELECT COUNT(*)
             FROM reservations
             WHERE id_room = :id_room
               AND tanggal_reservasi = :tanggal
               AND status IN ('menunggu', 'dikonfirmasi')
               AND jam_mulai < :jam_selesai
               AND jam_selesai > :jam_mulai"
        );
        $conflictStatement->execute(array(
            ':id_room' => $reservation['id_room'],
            ':tanggal' => $reservation['tanggal_reservasi'],
            ':jam_selesai' => $reservation['jam_selesai'] . ':00',
            ':jam_mulai' => $reservation['jam_mulai'] . ':00'
        ));
        if ((int) $conflictStatement->fetchColumn() > 0) {
            $pdo->rollBack();
            return array(
                'success' => false,
                'reason' => 'conflict',
                'message' => 'Jadwal yang kamu pilih baru saja terisi. Silakan pilih jam atau tanggal lain.'
            );
        }

        $insertStatement = $pdo->prepare(
            "INSERT INTO reservations
             (booking_code, id_user, id_room, tanggal_reservasi, jam_mulai, jam_selesai,
              durasi_jam, jumlah_orang, harga_per_jam, total_harga, catatan_user, status)
             VALUES
             (:booking_code, :id_user, :id_room, :tanggal, :jam_mulai, :jam_selesai,
              :durasi, :jumlah_orang, :harga, :total, :catatan, 'menunggu')"
        );

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $bookingCode = generateBookingCode();
            try {
                $insertStatement->execute(array(
                    ':booking_code' => $bookingCode,
                    ':id_user' => $userId,
                    ':id_room' => $reservation['id_room'],
                    ':tanggal' => $reservation['tanggal_reservasi'],
                    ':jam_mulai' => $reservation['jam_mulai'] . ':00',
                    ':jam_selesai' => $reservation['jam_selesai'] . ':00',
                    ':durasi' => $reservation['durasi_jam'],
                    ':jumlah_orang' => $reservation['jumlah_orang'],
                    ':harga' => $reservation['harga_per_jam'],
                    ':total' => $reservation['total_harga'],
                    ':catatan' => $reservation['catatan_user'] !== '' ? $reservation['catatan_user'] : null
                ));
                $reservation['id_reservation'] = (int) $pdo->lastInsertId();
                $reservation['booking_code'] = $bookingCode;
                $pdo->commit();

                return array('success' => true, 'reservation' => $reservation);
            } catch (PDOException $exception) {
                $isDuplicate = isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062;
                if (!$isDuplicate) {
                    throw $exception;
                }
            }
        }

        $pdo->rollBack();
        return array('success' => false, 'reason' => 'storage_error', 'message' => 'Kode booking belum dapat dibuat. Silakan coba kembali.');
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal membuat reservasi: ' . $exception->getMessage());

        return array('success' => false, 'reason' => 'storage_error', 'message' => 'Reservasi belum dapat disimpan. Silakan coba kembali.');
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal membuat kode booking: ' . $exception->getMessage());

        return array('success' => false, 'reason' => 'storage_error', 'message' => 'Reservasi belum dapat disimpan. Silakan coba kembali.');
    }
}

function tandaiKedaluwarsa($pdo)
{
    try {
        $statement = $pdo->prepare(
            "UPDATE reservations
             SET status = :status, catatan_admin = :catatan, status_diubah_pada = NOW()
             WHERE status = :status_lama
               AND TIMESTAMP(tanggal_reservasi, jam_mulai) <= NOW()"
        );
        $statement->execute(array(
            ':status' => 'dibatalkan',
            ':catatan' => 'Kedaluwarsa: tidak diproses sebelum jadwal',
            ':status_lama' => 'menunggu'
        ));

        return true;
    } catch (PDOException $exception) {
        error_log('Gagal menandai reservasi kedaluwarsa: ' . $exception->getMessage());
        return false;
    }
}

function ubahStatusReservasiAdmin($pdo, $reservationId, $action, $adminNote)
{
    $validActions = array('confirm', 'reject', 'cancel', 'complete');
    if (!in_array($action, $validActions, true)) {
        return array('success' => false, 'message' => 'Aksi status reservasi tidak valid.');
    }

    $adminNote = is_string($adminNote) ? trim($adminNote) : '';
    if (strlen($adminNote) > 5000) {
        return array('success' => false, 'message' => 'Catatan admin maksimal 5.000 karakter.');
    }
    if ($action === 'reject' && $adminNote === '') {
        return array('success' => false, 'message' => 'Catatan wajib diisi saat menolak reservasi.');
    }

    try {
        $pdo->beginTransaction();
        $roomIdStatement = $pdo->prepare(
            'SELECT id_room FROM reservations WHERE id_reservation = :id_reservation'
        );
        $roomIdStatement->execute(array(':id_reservation' => $reservationId));
        $roomId = $roomIdStatement->fetchColumn();

        if (!$roomId) {
            $pdo->rollBack();
            return array('success' => false, 'message' => 'Reservasi tidak ditemukan.');
        }

        $roomLock = $pdo->prepare(
            'SELECT id_room FROM rooms WHERE id_room = :id_room FOR UPDATE'
        );
        $roomLock->execute(array(':id_room' => $roomId));
        if (!$roomLock->fetchColumn()) {
            $pdo->rollBack();
            return array('success' => false, 'message' => 'Ruangan reservasi tidak ditemukan.');
        }

        $reservationStatement = $pdo->prepare(
            'SELECT id_reservation, id_room, status, tanggal_reservasi, jam_mulai, jam_selesai
             FROM reservations
             WHERE id_reservation = :id_reservation
             FOR UPDATE'
        );
        $reservationStatement->execute(array(':id_reservation' => $reservationId));
        $reservation = $reservationStatement->fetch(PDO::FETCH_ASSOC);
        if (!$reservation) {
            $pdo->rollBack();
            return array('success' => false, 'message' => 'Reservasi tidak ditemukan.');
        }

        $newStatus = '';
        if ($action === 'confirm' && $reservation['status'] === 'menunggu') {
            $start = new DateTime(
                $reservation['tanggal_reservasi'] . ' ' . $reservation['jam_mulai'],
                new DateTimeZone('Asia/Jakarta')
            );
            if ($start <= new DateTime('now', new DateTimeZone('Asia/Jakarta'))) {
                $pdo->rollBack();
                return array('success' => false, 'message' => 'Reservasi yang jadwal mulainya sudah lewat tidak dapat dikonfirmasi.');
            }

            $conflictStatement = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM reservations
                 WHERE id_room = :id_room
                   AND id_reservation <> :id_reservation
                   AND tanggal_reservasi = :tanggal
                   AND status IN ('menunggu', 'dikonfirmasi')
                   AND jam_mulai < :jam_selesai
                   AND jam_selesai > :jam_mulai"
            );
            $conflictStatement->execute(array(
                ':id_room' => $reservation['id_room'],
                ':id_reservation' => $reservationId,
                ':tanggal' => $reservation['tanggal_reservasi'],
                ':jam_selesai' => $reservation['jam_selesai'],
                ':jam_mulai' => $reservation['jam_mulai']
            ));
            if ((int) $conflictStatement->fetchColumn() > 0) {
                $pdo->rollBack();
                return array('success' => false, 'message' => 'Jadwal reservasi bentrok dengan reservasi aktif lain.');
            }
            $newStatus = 'dikonfirmasi';
        } elseif ($action === 'reject' && $reservation['status'] === 'menunggu') {
            $newStatus = 'ditolak';
        } elseif ($action === 'cancel'
            && in_array($reservation['status'], array('menunggu', 'dikonfirmasi'), true)) {
            if ($reservation['status'] === 'dikonfirmasi' && $adminNote === '') {
                $pdo->rollBack();
                return array('success' => false, 'message' => 'Catatan wajib diisi saat admin membatalkan reservasi yang dikonfirmasi.');
            }
            $newStatus = 'dibatalkan';
        } elseif ($action === 'complete' && $reservation['status'] === 'dikonfirmasi') {
            $end = new DateTime(
                $reservation['tanggal_reservasi'] . ' ' . $reservation['jam_selesai'],
                new DateTimeZone('Asia/Jakarta')
            );
            if ($end > new DateTime('now', new DateTimeZone('Asia/Jakarta'))) {
                $pdo->rollBack();
                return array('success' => false, 'message' => 'Reservasi hanya dapat ditandai selesai setelah jam selesai terlewati.');
            }
            $newStatus = 'selesai';
        }

        if ($newStatus === '') {
            $pdo->rollBack();
            return array('success' => false, 'message' => 'Transisi status reservasi ini tidak diizinkan.');
        }

        $updateSql = 'UPDATE reservations
                      SET status = :status, status_diubah_pada = NOW()';
        $parameters = array(
            ':status' => $newStatus,
            ':id_reservation' => $reservationId,
            ':status_lama' => $reservation['status']
        );
        if ($adminNote !== '' && in_array($action, array('reject', 'cancel'), true)) {
            $updateSql .= ', catatan_admin = :catatan_admin';
            $parameters[':catatan_admin'] = $adminNote;
        }
        $updateSql .= ' WHERE id_reservation = :id_reservation AND status = :status_lama';
        $updateStatement = $pdo->prepare($updateSql);
        $updateStatement->execute($parameters);

        if ($updateStatement->rowCount() !== 1) {
            $pdo->rollBack();
            return array('success' => false, 'message' => 'Status reservasi berubah. Muat ulang halaman sebelum mencoba kembali.');
        }

        $pdo->commit();
        return array('success' => true, 'message' => 'Status reservasi berhasil diperbarui menjadi ' . labelStatusReservasi($newStatus) . '.');
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal mengubah status reservasi admin: ' . $exception->getMessage());

        return array('success' => false, 'message' => 'Status reservasi belum dapat diperbarui. Silakan coba kembali.');
    }
}

function formatTanggalIndo($date)
{
    $dayNames = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $monthNames = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    $timestamp = strtotime($date);

    return $dayNames[(int) date('w', $timestamp)] . ', ' . date('j', $timestamp)
        . ' ' . $monthNames[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

function formatJam($time)
{
    return date('H.i', strtotime($time));
}

function labelStatusReservasi($status)
{
    $labels = array(
        'menunggu' => 'Menunggu Konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
        'selesai' => 'Selesai'
    );

    return isset($labels[$status]) ? $labels[$status] : 'Status tidak diketahui';
}

function userBolehBatalkan($reservation)
{
    if (!isset($reservation['status'], $reservation['tanggal_reservasi'], $reservation['jam_mulai'])) {
        return false;
    }

    if ($reservation['status'] !== 'menunggu' && $reservation['status'] !== 'dikonfirmasi') {
        return false;
    }

    $timezone = new DateTimeZone('Asia/Jakarta');
    $start = new DateTime($reservation['tanggal_reservasi'] . ' ' . $reservation['jam_mulai'], $timezone);
    $now = new DateTime('now', $timezone);

    if ($reservation['status'] === 'menunggu') {
        return $start > $now;
    }

    $minimumCancellationTime = clone $now;
    $minimumCancellationTime->modify('+' . BATAS_PEMBATALAN_JAM . ' hour');

    return $start >= $minimumCancellationTime;
}

function appUrl($path)
{
    $base = rtrim(APP_BASE_URL, '/');
    $path = ltrim($path, '/');

    return $base . '/' . $path;
}

function startAppSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookiePath = rtrim(APP_BASE_URL, '/') . '/';

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    session_name('SINGZOSESSID');

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(array(
            'lifetime' => 0,
            'path' => $cookiePath,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ));
    } else {
        // PHP 5.6 belum menerima opsi SameSite; sisipkan atribut pada path cookie.
        session_set_cookie_params(0, $cookiePath . '; samesite=Lax', '', $secure, true);
    }

    session_start();
}

function csrfToken()
{
    startAppSession();

    if (empty($_SESSION['csrf_token'])) {
        $strong = false;
        $token = openssl_random_pseudo_bytes(32, $strong);
        if ($token === false || !$strong) {
            error_log('Tidak tersedia sumber acak kriptografis untuk token CSRF.');
            throw new RuntimeException('Sesi keamanan tidak dapat dibuat. Silakan coba kembali.');
        }
        $_SESSION['csrf_token'] = bin2hex($token);
    }

    return $_SESSION['csrf_token'];
}

function isValidCsrfToken($token)
{
    startAppSession();

    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash($key, $value)
{
    startAppSession();
    $_SESSION['flash_messages'][$key] = $value;
}

function getFlash($key)
{
    startAppSession();

    if (!isset($_SESSION['flash_messages'][$key])) {
        return null;
    }

    $value = $_SESSION['flash_messages'][$key];
    unset($_SESSION['flash_messages'][$key]);

    return $value;
}

function redirectTo($path)
{
    header('Location: ' . appUrl($path));
    exit;
}
