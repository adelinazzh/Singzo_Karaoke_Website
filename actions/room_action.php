<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('admin/rooms/index.php');
}

$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
$roomId = isset($_POST['id_room']) && is_scalar($_POST['id_room'])
    ? filter_var($_POST['id_room'], FILTER_VALIDATE_INT)
    : false;
$formPath = $action === 'update' && $roomId ? 'admin/rooms/edit.php?id_room=' . (int) $roomId : 'admin/rooms/create.php';

if ($action === 'update' && (!$roomId || $roomId < 1)) {
    setFlash('room_notice', array('type' => 'danger', 'message' => 'Data ruangan yang diubah tidak valid.'));
    redirectTo('admin/rooms/index.php');
}

if (!isValidCsrfToken(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
    setFlash('room_notice', array('type' => 'danger', 'message' => 'Sesi formulir tidak valid. Silakan coba kembali.'));
    redirectTo('admin/rooms/index.php');
}

if ($action === 'delete') {
    if (!$roomId || $roomId < 1) {
        setFlash('room_notice', array('type' => 'danger', 'message' => 'Data ruangan tidak valid.'));
        redirectTo('admin/rooms/index.php');
    }

    try {
        $reservationCount = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE id_room = :id_room');
        $reservationCount->execute(array(':id_room' => $roomId));
        if ((int) $reservationCount->fetchColumn() > 0) {
            setFlash('room_notice', array('type' => 'danger', 'message' => 'Ruangan memiliki riwayat reservasi. Nonaktifkan ruangan ini sebagai gantinya.'));
            redirectTo('admin/rooms/index.php');
        }

        $deleteStatement = $pdo->prepare('DELETE FROM rooms WHERE id_room = :id_room');
        $deleteStatement->execute(array(':id_room' => $roomId));
        if ($deleteStatement->rowCount() !== 1) {
            setFlash('room_notice', array('type' => 'danger', 'message' => 'Ruangan tidak ditemukan atau sudah dihapus.'));
            redirectTo('admin/rooms/index.php');
        }

        setFlash('room_notice', array('type' => 'success', 'message' => 'Ruangan berhasil dihapus.'));
    } catch (PDOException $exception) {
        error_log('Gagal menghapus ruangan: ' . $exception->getMessage());
        setFlash('room_notice', array('type' => 'danger', 'message' => 'Ruangan belum dapat dihapus. Silakan coba kembali.'));
    }

    redirectTo('admin/rooms/index.php');
}

if ($action !== 'create' && $action !== 'update') {
    setFlash('room_notice', array('type' => 'danger', 'message' => 'Aksi ruangan tidak dikenali.'));
    redirectTo('admin/rooms/index.php');
}

$name = isset($_POST['nama_room']) && is_string($_POST['nama_room']) ? trim($_POST['nama_room']) : '';
$typeId = isset($_POST['id_type']) && is_scalar($_POST['id_type']) ? filter_var($_POST['id_type'], FILTER_VALIDATE_INT) : false;
$capacityMin = isset($_POST['kapasitas_min']) && is_scalar($_POST['kapasitas_min']) ? filter_var($_POST['kapasitas_min'], FILTER_VALIDATE_INT) : false;
$capacityMax = isset($_POST['kapasitas_max']) && is_scalar($_POST['kapasitas_max']) ? filter_var($_POST['kapasitas_max'], FILTER_VALIDATE_INT) : false;
$price = isset($_POST['harga_per_jam']) && is_string($_POST['harga_per_jam']) ? trim($_POST['harga_per_jam']) : '';
$description = isset($_POST['deskripsi']) && is_string($_POST['deskripsi']) ? trim($_POST['deskripsi']) : '';
$status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';
$submittedFacilities = isset($_POST['facilities']) && is_array($_POST['facilities']) ? $_POST['facilities'] : array();
$facilityIds = array();
$errors = array();

if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
    $errors[] = 'Nama ruangan wajib diisi dan maksimal 100 karakter.';
}
if (!$typeId || $typeId < 1) {
    $errors[] = 'Pilih tipe ruangan yang valid.';
}
if (!$capacityMin || $capacityMin < 1) {
    $errors[] = 'Kapasitas minimum harus berupa bilangan bulat minimal 1.';
}
if (!$capacityMax || $capacityMax < 1) {
    $errors[] = 'Kapasitas maksimum harus berupa bilangan bulat minimal 1.';
} elseif ($capacityMin && $capacityMax < $capacityMin) {
    $errors[] = 'Kapasitas maksimum tidak boleh lebih kecil dari kapasitas minimum.';
}
if (!preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/', $price) || (float) $price <= 0) {
    $errors[] = 'Harga per jam harus berupa angka lebih besar dari 0 dengan maksimal 2 angka desimal.';
}
if ($description === '' || strlen($description) > 60000) {
    $errors[] = 'Deskripsi wajib diisi dan maksimal 60.000 karakter.';
}
if ($status !== 'aktif' && $status !== 'nonaktif') {
    $errors[] = 'Pilih status ruangan yang valid.';
}

foreach ($submittedFacilities as $facilityId) {
    if (!is_scalar($facilityId)) {
        $errors[] = 'Pilihan fasilitas tidak valid.';
        break;
    }
    $validatedId = filter_var($facilityId, FILTER_VALIDATE_INT);
    if (!$validatedId || $validatedId < 1) {
        $errors[] = 'Pilihan fasilitas tidak valid.';
        break;
    }
    $facilityIds[] = (int) $validatedId;
}
$facilityIds = array_values(array_unique($facilityIds));

try {
    if (!$errors) {
        $typeCheck = $pdo->prepare('SELECT COUNT(*) FROM room_types WHERE id_type = :id_type');
        $typeCheck->execute(array(':id_type' => $typeId));
        if ((int) $typeCheck->fetchColumn() !== 1) {
            $errors[] = 'Tipe ruangan yang dipilih tidak tersedia.';
        }
    }

    if (!$errors) {
        $nameCheckSql = 'SELECT COUNT(*) FROM rooms WHERE nama_room = :nama_room';
        $nameParams = array(':nama_room' => $name);
        if ($action === 'update') {
            if (!$roomId || $roomId < 1) {
                $errors[] = 'Data ruangan yang diubah tidak valid.';
            } else {
                $nameCheckSql .= ' AND id_room <> :id_room';
                $nameParams[':id_room'] = $roomId;
            }
        }

        if (!$errors) {
            $nameCheck = $pdo->prepare($nameCheckSql);
            $nameCheck->execute($nameParams);
            if ((int) $nameCheck->fetchColumn() > 0) {
                $errors[] = 'Nama ruangan sudah digunakan. Pilih nama lain.';
            }
        }
    }

    if (!$errors && $facilityIds) {
        $facilityPlaceholders = array();
        $facilityParams = array();
        foreach ($facilityIds as $index => $facilityId) {
            $placeholder = ':facility_' . $index;
            $facilityPlaceholders[] = $placeholder;
            $facilityParams[$placeholder] = $facilityId;
        }
        $facilityCheck = $pdo->prepare(
            'SELECT COUNT(*) FROM facilities WHERE id_facility IN (' . implode(', ', $facilityPlaceholders) . ')'
        );
        $facilityCheck->execute($facilityParams);
        if ((int) $facilityCheck->fetchColumn() !== count($facilityIds)) {
            $errors[] = 'Satu atau beberapa fasilitas yang dipilih tidak tersedia.';
        }
    }

    $upcomingCount = 0;
    if (!$errors && $action === 'update' && $status === 'nonaktif') {
        $upcomingStatement = $pdo->prepare(
            "SELECT COUNT(*)
             FROM reservations
             WHERE id_room = :id_room
               AND status IN ('menunggu', 'dikonfirmasi')
               AND TIMESTAMP(tanggal_reservasi, jam_mulai) > NOW()"
        );
        $upcomingStatement->execute(array(':id_room' => $roomId));
        $upcomingCount = (int) $upcomingStatement->fetchColumn();
    }

    if (!$errors) {
        $pdo->beginTransaction();
        if ($action === 'create') {
            $roomStatement = $pdo->prepare(
                'INSERT INTO rooms (id_type, nama_room, kapasitas_min, kapasitas_max, harga_per_jam, deskripsi, status)
                 VALUES (:id_type, :nama_room, :kapasitas_min, :kapasitas_max, :harga, :deskripsi, :status)'
            );
            $roomStatement->execute(array(
                ':id_type' => $typeId,
                ':nama_room' => $name,
                ':kapasitas_min' => $capacityMin,
                ':kapasitas_max' => $capacityMax,
                ':harga' => $price,
                ':deskripsi' => $description,
                ':status' => $status
            ));
            $roomId = (int) $pdo->lastInsertId();
        } else {
            $roomExists = $pdo->prepare('SELECT COUNT(*) FROM rooms WHERE id_room = :id_room');
            $roomExists->execute(array(':id_room' => $roomId));
            if ((int) $roomExists->fetchColumn() !== 1) {
                $pdo->rollBack();
                setFlash('room_notice', array('type' => 'danger', 'message' => 'Ruangan yang akan diubah tidak ditemukan.'));
                redirectTo('admin/rooms/index.php');
            }

            $roomStatement = $pdo->prepare(
                'UPDATE rooms
                 SET id_type = :id_type, nama_room = :nama_room,
                     kapasitas_min = :kapasitas_min, kapasitas_max = :kapasitas_max,
                     harga_per_jam = :harga, deskripsi = :deskripsi, status = :status
                 WHERE id_room = :id_room'
            );
            $roomStatement->execute(array(
                ':id_type' => $typeId,
                ':nama_room' => $name,
                ':kapasitas_min' => $capacityMin,
                ':kapasitas_max' => $capacityMax,
                ':harga' => $price,
                ':deskripsi' => $description,
                ':status' => $status,
                ':id_room' => $roomId
            ));

            $removeFacilities = $pdo->prepare('DELETE FROM room_facilities WHERE id_room = :id_room');
            $removeFacilities->execute(array(':id_room' => $roomId));
        }

        $facilityInsert = $pdo->prepare(
            'INSERT INTO room_facilities (id_room, id_facility) VALUES (:id_room, :id_facility)'
        );
        foreach ($facilityIds as $facilityId) {
            $facilityInsert->execute(array(':id_room' => $roomId, ':id_facility' => $facilityId));
        }

        $pdo->commit();
        if ($action === 'update' && $status === 'nonaktif' && $upcomingCount > 0) {
            setFlash('room_notice', array(
                'type' => 'warning',
                'message' => 'Ruangan dinonaktifkan. ' . $upcomingCount . ' reservasi aktif mendatang tetap berlaku dan tidak dibatalkan.'
            ));
        } else {
            setFlash('room_notice', array(
                'type' => 'success',
                'message' => $action === 'create' ? 'Ruangan berhasil ditambahkan.' : 'Perubahan ruangan berhasil disimpan.'
            ));
        }
        redirectTo('admin/rooms/index.php');
    }
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Gagal menyimpan data ruangan: ' . $exception->getMessage());
    $errors[] = 'Data ruangan belum dapat disimpan. Periksa kembali isian dan coba lagi.';
}

setFlash('room_errors', $errors);
setFlash('room_old', array(
    'id_room' => $roomId,
    'nama_room' => $name,
    'id_type' => $typeId ? $typeId : '',
    'kapasitas_min' => $capacityMin ? $capacityMin : '',
    'kapasitas_max' => $capacityMax ? $capacityMax : '',
    'harga_per_jam' => $price,
    'deskripsi' => $description,
    'status' => $status,
    'facilities' => $facilityIds
));
redirectTo($formPath);
