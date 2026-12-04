<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/database.php';

$expiryUpdated = tandaiKedaluwarsa($pdo);
$metrics = array(
    'pending' => 0,
    'confirmed' => 0,
    'customers' => 0,
    'rooms' => 0
);
$pendingReservations = array();
$pageError = false;

try {
    $statusStatement = $pdo->prepare(
        'SELECT status, COUNT(*) AS total
         FROM reservations
         GROUP BY status'
    );
    $statusStatement->execute();
    foreach ($statusStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if ($row['status'] === 'menunggu') {
            $metrics['pending'] = (int) $row['total'];
        } elseif ($row['status'] === 'dikonfirmasi') {
            $metrics['confirmed'] = (int) $row['total'];
        }
    }

    $metrics['customers'] = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $metrics['rooms'] = (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'aktif'")->fetchColumn();

    $pendingStatement = $pdo->prepare(
        "SELECT r.id_reservation, r.booking_code, r.tanggal_reservasi,
                r.jam_mulai, r.jam_selesai, u.nama_lengkap, rooms.nama_room
         FROM reservations r
         INNER JOIN customers u ON u.id_user = r.id_user
         INNER JOIN rooms ON rooms.id_room = r.id_room
         WHERE r.status = 'menunggu'
         ORDER BY r.tanggal_reservasi ASC, r.jam_mulai ASC
         LIMIT 6"
    );
    $pendingStatement->execute();
    $pendingReservations = $pendingStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat dashboard admin: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Dashboard Admin';
$activeMenu = 'admin/dashboard.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Dashboard Admin</h1><p>Ringkasan aktivitas SINGZO KARAOKE hari ini.</p></div>
        <a class="button button--pink" href="<?php echo e(appUrl('admin/reservations/index.php')); ?>">Kelola Reservasi <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <?php if (!$expiryUpdated) { ?><div class="alert alert-danger" role="alert">Status reservasi kedaluwarsa belum dapat diperbarui.</div><?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Ringkasan dashboard belum dapat dimuat. Silakan coba kembali.</div>
    <?php } else { ?>
        <section class="dashboard-metrics" aria-label="Ringkasan data">
            <article class="dashboard-metric"><span class="dashboard-metric__icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><span>Menunggu Konfirmasi</span><strong><?php echo (int) $metrics['pending']; ?></strong><a href="<?php echo e(appUrl('admin/reservations/index.php?status=menunggu')); ?>">Tinjau permintaan <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></article>
            <article class="dashboard-metric"><span class="dashboard-metric__icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span><span>Dikonfirmasi</span><strong><?php echo (int) $metrics['confirmed']; ?></strong><a href="<?php echo e(appUrl('admin/reservations/index.php?status=dikonfirmasi')); ?>">Lihat reservasi <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></article>
            <article class="dashboard-metric"><span class="dashboard-metric__icon"><i class="bi bi-people" aria-hidden="true"></i></span><span>Pelanggan</span><strong><?php echo (int) $metrics['customers']; ?></strong><a href="<?php echo e(appUrl('admin/customers/index.php')); ?>">Lihat pelanggan <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></article>
            <article class="dashboard-metric"><span class="dashboard-metric__icon"><i class="bi bi-music-note-list" aria-hidden="true"></i></span><span>Ruangan Aktif</span><strong><?php echo (int) $metrics['rooms']; ?></strong><a href="<?php echo e(appUrl('admin/rooms/index.php')); ?>">Kelola ruangan <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></article>
        </section>
        <section class="admin-card mt-4">
            <div class="dashboard-section-heading"><div><h2>Perlu ditinjau</h2><p>Reservasi yang masih menunggu konfirmasi admin.</p></div><a class="button button--light-outline" href="<?php echo e(appUrl('admin/reservations/index.php?status=menunggu')); ?>">Lihat Semua</a></div>
            <?php if (!$pendingReservations) { ?>
                <div class="empty-state"><i class="bi bi-check2-circle" aria-hidden="true"></i><h2>Tidak ada permintaan tertunda</h2><p>Reservasi baru akan muncul di bagian ini.</p></div>
            <?php } else { ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Kode booking</th><th>Pelanggan</th><th>Ruangan</th><th>Jadwal</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($pendingReservations as $reservation) { ?>
                                <tr>
                                    <td><span class="room-admin-name"><?php echo e($reservation['booking_code']); ?></span></td>
                                    <td><?php echo e($reservation['nama_lengkap']); ?></td>
                                    <td><?php echo e($reservation['nama_room']); ?></td>
                                    <td><?php echo e(formatTanggalIndo($reservation['tanggal_reservasi'])); ?><span class="table-subtext"><?php echo e(formatJam($reservation['jam_mulai'])); ?>-<?php echo e(formatJam($reservation['jam_selesai'])); ?></span></td>
                                    <td><a class="button button--light-outline" href="<?php echo e(appUrl('admin/reservations/detail.php?id_reservation=' . (int) $reservation['id_reservation'])); ?>">Tinjau</a></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        <section class="dashboard-shortcuts">
            <a href="<?php echo e(appUrl('admin/schedules/index.php')); ?>"><i class="bi bi-calendar3" aria-hidden="true"></i><span><strong>Lihat jadwal</strong><small>Pantau slot ruangan berdasarkan tanggal.</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            <a href="<?php echo e(appUrl('admin/faqs/index.php')); ?>"><i class="bi bi-question-circle" aria-hidden="true"></i><span><strong>Kelola FAQ</strong><small>Perbarui informasi untuk pelanggan.</small></span><i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
