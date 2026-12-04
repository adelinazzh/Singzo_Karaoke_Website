<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$selectedDate = isset($_GET['tanggal']) && is_string($_GET['tanggal'])
    ? $_GET['tanggal']
    : date('Y-m-d');
$invalidDate = !validCalendarDate($selectedDate);
$pageError = false;
$rooms = array();
$reservationsByRoom = array();

if ($invalidDate) {
    $selectedDate = date('Y-m-d');
}

try {
    $roomStatement = $pdo->prepare(
        "SELECT id_room, nama_room
         FROM rooms
         WHERE status = 'aktif'
         ORDER BY nama_room ASC"
    );
    $roomStatement->execute();
    $rooms = $roomStatement->fetchAll(PDO::FETCH_ASSOC);

    $reservationStatement = $pdo->prepare(
        "SELECT r.id_reservation, r.id_room, r.booking_code, r.jam_mulai,
                r.jam_selesai, r.status, u.nama_lengkap
         FROM reservations r
         INNER JOIN customers u ON u.id_user = r.id_user
         WHERE r.tanggal_reservasi = :tanggal
           AND r.status IN ('menunggu', 'dikonfirmasi')
         ORDER BY r.jam_mulai ASC"
    );
    $reservationStatement->execute(array(':tanggal' => $selectedDate));
    foreach ($reservationStatement->fetchAll(PDO::FETCH_ASSOC) as $reservation) {
        $reservationsByRoom[(int) $reservation['id_room']][] = $reservation;
    }
} catch (PDOException $exception) {
    error_log('Gagal memuat jadwal admin: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Jadwal Ruangan';
$activeMenu = 'admin/schedules/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Jadwal Ruangan</h1><p>Pantau reservasi aktif per ruangan dan jam operasional.</p></div>
    </div>
    <?php if ($invalidDate) { ?>
        <div class="alert alert-warning" role="alert">Tanggal yang dipilih tidak valid. Jadwal hari ini ditampilkan.</div>
    <?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Jadwal belum dapat dimuat. Silakan coba kembali.</div>
    <?php } else { ?>
        <section class="admin-card">
            <form class="schedule-date-form" method="get" action="<?php echo e(appUrl('admin/schedules/index.php')); ?>">
                <div>
                    <label class="form-label" for="tanggal">Pilih tanggal</label>
                    <input class="form-control" type="date" name="tanggal" id="tanggal" value="<?php echo e($selectedDate); ?>" required>
                </div>
                <button class="button button--pink" type="submit">Tampilkan Jadwal</button>
            </form>
            <?php if (!$rooms) { ?>
                <div class="empty-state"><i class="bi bi-calendar3" aria-hidden="true"></i><h2>Belum ada ruangan aktif</h2><p>Ruangan aktif akan muncul pada jadwal.</p></div>
            <?php } else { ?>
                <div class="admin-table-wrap schedule-table-wrap">
                    <table class="admin-table schedule-table">
                        <thead>
                            <tr><th>Ruangan</th><?php for ($hour = (int) substr(JAM_BUKA, 0, 2); $hour < (int) substr(JAM_TUTUP, 0, 2); $hour++) { ?><th><?php echo sprintf('%02d.00', $hour); ?></th><?php } ?></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room) { ?>
                                <tr>
                                    <th scope="row"><span class="room-admin-name"><?php echo e($room['nama_room']); ?></span></th>
                                    <?php for ($hour = (int) substr(JAM_BUKA, 0, 2); $hour < (int) substr(JAM_TUTUP, 0, 2); $hour++) {
                                        $slotStart = sprintf('%02d:00:00', $hour);
                                        $slotEnd = sprintf('%02d:00:00', $hour + 1);
                                        $slotReservations = array();
                                        if (isset($reservationsByRoom[(int) $room['id_room']])) {
                                            foreach ($reservationsByRoom[(int) $room['id_room']] as $reservation) {
                                                if ($reservation['jam_mulai'] < $slotEnd && $reservation['jam_selesai'] > $slotStart) {
                                                    $slotReservations[] = $reservation;
                                                }
                                            }
                                        }
                                        ?>
                                        <td class="<?php echo $slotReservations ? 'schedule-cell--occupied' : 'schedule-cell--free'; ?>">
                                            <?php if ($slotReservations) {
                                                foreach ($slotReservations as $reservation) { ?>
                                                    <a class="schedule-booking" href="<?php echo e(appUrl('admin/reservations/detail.php?id_reservation=' . (int) $reservation['id_reservation'])); ?>">
                                                        <strong><?php echo e($reservation['booking_code']); ?></strong>
                                                        <span><?php echo e($reservation['nama_lengkap']); ?></span>
                                                        <span class="badge-status badge-status--<?php echo e($reservation['status']); ?>"><?php echo e(labelStatusReservasi($reservation['status'])); ?></span>
                                                    </a>
                                                <?php }
                                            } else { ?>
                                                <span class="schedule-free-label">Tersedia</span>
                                            <?php } ?>
                                        </td>
                                    <?php } ?>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <p class="form-help mt-3">Reservasi Menunggu dan Dikonfirmasi ditampilkan sebagai slot terisi. Pilih kode booking untuk membuka detail.</p>
            <?php } ?>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
