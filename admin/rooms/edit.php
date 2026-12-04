<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$roomId = filter_input(INPUT_GET, 'id_room', FILTER_VALIDATE_INT);
$room = null;
$roomTypes = array();
$facilityList = array();
$selectedFacilityIds = array();
$upcomingActiveCount = 0;
$errors = getFlash('room_errors');
$oldValues = getFlash('room_old');
$pageError = false;

if (!is_array($errors)) {
    $errors = array();
}

if (!$roomId || $roomId < 1) {
    http_response_code(404);
} else {
    try {
        $roomStatement = $pdo->prepare(
            'SELECT id_room, nama_room, id_type, kapasitas_min, kapasitas_max,
                    harga_per_jam, deskripsi, status
             FROM rooms
             WHERE id_room = :id_room
             LIMIT 1'
        );
        $roomStatement->execute(array(':id_room' => $roomId));
        $room = $roomStatement->fetch(PDO::FETCH_ASSOC);

        if ($room) {
            $typeStatement = $pdo->prepare('SELECT id_type, nama_type FROM room_types ORDER BY id_type ASC');
            $typeStatement->execute();
            $roomTypes = $typeStatement->fetchAll(PDO::FETCH_ASSOC);

            $facilityStatement = $pdo->prepare('SELECT id_facility, nama_fasilitas, ikon FROM facilities ORDER BY id_facility ASC');
            $facilityStatement->execute();
            $facilityList = $facilityStatement->fetchAll(PDO::FETCH_ASSOC);

            foreach (getRoomFacilities($pdo, $roomId) as $facility) {
                $selectedFacilityIds[] = (int) $facility['id_facility'];
            }

            $upcomingStatement = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM reservations
                 WHERE id_room = :id_room
                   AND status IN ('menunggu', 'dikonfirmasi')
                   AND TIMESTAMP(tanggal_reservasi, jam_mulai) > NOW()"
            );
            $upcomingStatement->execute(array(':id_room' => $roomId));
            $upcomingActiveCount = (int) $upcomingStatement->fetchColumn();
        } else {
            http_response_code(404);
        }
    } catch (PDOException $exception) {
        error_log('Gagal memuat form edit ruangan: ' . $exception->getMessage());
        $pageError = true;
    }
}

if (is_array($oldValues)) {
    $room = array_merge($room ? $room : array(), $oldValues);
    $selectedFacilityIds = isset($oldValues['facilities']) && is_array($oldValues['facilities'])
        ? array_map('intval', $oldValues['facilities'])
        : $selectedFacilityIds;
}

$roomData = $room;
$roomFormAction = 'update';
$pageTitle = $room ? 'Ubah Ruangan' : 'Ruangan Tidak Ditemukan';
$activeMenu = 'admin/rooms/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Data ruangan belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (!$room) { ?>
        <div class="empty-state"><i class="bi bi-music-note-list" aria-hidden="true"></i><h1>Ruangan tidak ditemukan</h1><p>Data ruangan tidak tersedia.</p><a class="button button--pink" href="<?php echo e(appUrl('admin/rooms/index.php')); ?>">Kembali ke daftar ruangan</a></div>
    <?php } else { ?>
        <div class="app-page-header">
            <div><h1>Ubah Ruangan</h1><p>Perbarui informasi <?php echo e($room['nama_room']); ?>.</p></div>
        </div>
        <?php if ($errors) { ?><div class="alert alert-danger" role="alert"><ul class="auth-error-list"><?php foreach ($errors as $error) { ?><li><?php echo e($error); ?></li><?php } ?></ul></div><?php } ?>
        <?php if ($upcomingActiveCount > 0) { ?>
            <div class="alert alert-warning" role="alert">Ruangan ini masih memiliki <?php echo $upcomingActiveCount; ?> reservasi aktif mendatang. Menonaktifkan ruangan tidak membatalkan reservasi tersebut.</div>
        <?php } ?>
        <section class="admin-card">
            <?php require __DIR__ . '/../../includes/room_form.php'; ?>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
