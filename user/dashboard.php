<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$expiryUpdated = tandaiKedaluwarsa($pdo);
$statusCounts = array(
    'menunggu' => 0,
    'dikonfirmasi' => 0,
    'selesai' => 0
);
$upcomingReservations = array();
$pageError = false;

try {
    $statusStatement = $pdo->prepare(
        'SELECT status, COUNT(*) AS total
         FROM reservations
         WHERE id_user = :id_user
         GROUP BY status'
    );
    $statusStatement->execute(array(':id_user' => (int) $_SESSION['user_id']));
    foreach ($statusStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($statusCounts[$row['status']])) {
            $statusCounts[$row['status']] = (int) $row['total'];
        }
    }

    $upcomingStatement = $pdo->prepare(
        "SELECT r.id_reservation, r.booking_code, r.tanggal_reservasi,
                r.jam_mulai, r.jam_selesai, r.total_harga, r.status, rooms.nama_room
         FROM reservations r
         INNER JOIN rooms ON rooms.id_room = r.id_room
         WHERE r.id_user = :id_user
           AND r.status IN ('menunggu', 'dikonfirmasi')
           AND TIMESTAMP(r.tanggal_reservasi, r.jam_mulai) > NOW()
         ORDER BY r.tanggal_reservasi ASC, r.jam_mulai ASC
         LIMIT 5"
    );
    $upcomingStatement->execute(array(':id_user' => (int) $_SESSION['user_id']));
    $upcomingReservations = $upcomingStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat dashboard pelanggan: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Dashboard Pelanggan';
$activeMenu = 'user/dashboard.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/user_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Halo, <?php echo e($_SESSION['user_name']); ?>!</h1><p>Semua yang kamu butuhkan untuk sesi karaoke berikutnya.</p></div>
        <a class="button button--pink" href="<?php echo e(appUrl('user/booking.php')); ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i>Buat Reservasi</a>
    </div>
    <?php if (!$expiryUpdated) { ?><div class="alert alert-danger" role="alert">Status reservasi kedaluwarsa belum dapat diperbarui.</div><?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Ringkasan akun belum dapat dimuat. Silakan coba kembali.</div>
    <?php } else { ?>
        <section class="dashboard-metrics dashboard-metrics--user" aria-label="Ringkasan reservasi">
            <article class="dashboard-metric"><span class="dashboard-metric__icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><span>Menunggu Konfirmasi</span><strong><?php echo (int) $statusCounts['menunggu']; ?></strong></article>
            <article class="dashboard-metric"><span class="dashboard-metric__icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span><span>Dikonfirmasi</span><strong><?php echo (int) $statusCounts['dikonfirmasi']; ?></strong></article>
            <article class="dashboard-metric"><span class="dashboard-metric__icon"><i class="bi bi-music-note-beamed" aria-hidden="true"></i></span><span>Selesai</span><strong><?php echo (int) $statusCounts['selesai']; ?></strong></article>
        </section>
        <section class="admin-card mt-4">
            <div class="dashboard-section-heading"><div><h2>Jadwal mendatang</h2><p>Reservasi Menunggu dan Dikonfirmasi milikmu.</p></div><a class="button button--light-outline" href="<?php echo e(appUrl('user/my_reservations.php')); ?>">Semua Reservasi</a></div>
            <?php if (!$upcomingReservations) { ?>
                <div class="empty-state"><i class="bi bi-calendar2-heart" aria-hidden="true"></i><h2>Belum ada jadwal mendatang</h2><p>Pilih ruangan dan waktu untuk memulai.</p><a class="button button--pink" href="<?php echo e(appUrl('user/booking.php')); ?>">Cari Jadwal</a></div>
            <?php } else { ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Kode booking</th><th>Ruangan</th><th>Tanggal & jam</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($upcomingReservations as $reservation) { ?>
                                <tr>
                                    <td><span class="room-admin-name"><?php echo e($reservation['booking_code']); ?></span></td>
                                    <td><?php echo e($reservation['nama_room']); ?></td>
                                    <td><?php echo e(formatTanggalIndo($reservation['tanggal_reservasi'])); ?><span class="table-subtext"><?php echo e(formatJam($reservation['jam_mulai'])); ?>-<?php echo e(formatJam($reservation['jam_selesai'])); ?></span></td>
                                    <td><?php echo e(formatRupiah($reservation['total_harga'])); ?></td>
                                    <td><span class="badge-status badge-status--<?php echo e($reservation['status']); ?>"><?php echo e(labelStatusReservasi($reservation['status'])); ?></span></td>
                                    <td><a class="button button--light-outline" href="<?php echo e(appUrl('user/reservation_detail.php?id_reservation=' . (int) $reservation['id_reservation'])); ?>">Detail</a></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <section class="dashboard-shortcuts dashboard-shortcuts--user">
            <a href="<?php echo e(appUrl('rooms.php')); ?>"><i class="bi bi-music-note-list" aria-hidden="true"></i><span><strong>Pilih ruangan</strong><small>Bandingkan kapasitas, fasilitas, dan tarif.</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <a href="<?php echo e(appUrl('user/profile.php')); ?>"><i class="bi bi-person" aria-hidden="true"></i><span><strong>Profil akun</strong><small>Periksa data kontak dan keamanan akun.</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
