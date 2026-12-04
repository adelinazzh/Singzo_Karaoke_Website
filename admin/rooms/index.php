<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$rooms = array();
$pageError = false;
$notice = getFlash('room_notice');

try {
    $statement = $pdo->prepare(
        "SELECT r.id_room, r.nama_room, r.kapasitas_min, r.kapasitas_max,
                r.harga_per_jam, r.status, rt.nama_type,
                (SELECT COUNT(*) FROM reservations all_reservations
                 WHERE all_reservations.id_room = r.id_room) AS reservation_count,
                (SELECT COUNT(*) FROM reservations upcoming
                 WHERE upcoming.id_room = r.id_room
                   AND upcoming.status IN ('menunggu', 'dikonfirmasi')
                   AND TIMESTAMP(upcoming.tanggal_reservasi, upcoming.jam_mulai) > NOW()) AS upcoming_active_count,
                (SELECT GROUP_CONCAT(f.nama_fasilitas ORDER BY f.id_facility SEPARATOR ', ')
                 FROM room_facilities rf
                 INNER JOIN facilities f ON f.id_facility = rf.id_facility
                 WHERE rf.id_room = r.id_room) AS facility_names
         FROM rooms r
         INNER JOIN room_types rt ON rt.id_type = r.id_type
         ORDER BY r.id_room ASC"
    );
    $statement->execute();
    $rooms = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat daftar ruangan admin: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Manajemen Ruangan';
$activeMenu = 'admin/rooms/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div>
            <h1>Manajemen Ruangan</h1>
            <p>Kelola informasi, fasilitas, dan status ruangan karaoke.</p>
        </div>
        <div class="app-page-actions">
            <a class="button button--pink" href="<?php echo e(appUrl('admin/rooms/create.php')); ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah Ruangan</a>
        </div>
    </div>

    <?php if (is_array($notice) && isset($notice['message'])) { ?>
        <div class="alert alert-<?php echo e(isset($notice['type']) ? $notice['type'] : 'info'); ?>" role="status" data-auto-dismiss><?php echo e($notice['message']); ?></div>
    <?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Data ruangan belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (!$rooms) { ?>
        <div class="empty-state"><i class="bi bi-music-note-list" aria-hidden="true"></i><h2>Belum ada data ruangan</h2><p>Tambahkan ruangan pertama untuk mulai mengelola pilihan karaoke.</p><a class="button button--pink" href="<?php echo e(appUrl('admin/rooms/create.php')); ?>">Tambah Ruangan</a></div>
    <?php } else { ?>
        <section class="admin-card">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Ruangan</th><th>Kapasitas</th><th>Tarif / Jam</th><th>Fasilitas</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room) { ?>
                            <tr>
                                <td><span class="room-admin-name"><?php echo e($room['nama_room']); ?></span><span class="room-admin-type"><?php echo e($room['nama_type']); ?> room</span></td>
                                <td><?php echo e($room['kapasitas_min']); ?>-<?php echo e($room['kapasitas_max']); ?> orang</td>
                                <td><?php echo e(formatRupiah($room['harga_per_jam'])); ?></td>
                                <td><span class="room-admin-facilities"><?php echo e($room['facility_names'] ? $room['facility_names'] : 'Belum ada fasilitas'); ?></span></td>
                                <td>
                                    <span class="room-state room-state--<?php echo $room['status'] === 'aktif' ? 'active' : 'inactive'; ?>"><?php echo $room['status'] === 'aktif' ? 'Aktif' : 'Nonaktif'; ?></span>
                                    <?php if ((int) $room['upcoming_active_count'] > 0) { ?>
                                        <span class="table-warning-note">Ada <?php echo (int) $room['upcoming_active_count']; ?> reservasi aktif mendatang.</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--light-outline" href="<?php echo e(appUrl('admin/rooms/edit.php?id_room=' . (int) $room['id_room'])); ?>">Ubah</a>
                                        <?php if ((int) $room['reservation_count'] === 0) { ?>
                                            <button class="button button--light-outline" type="button" data-bs-toggle="modal" data-bs-target="#deleteRoom<?php echo (int) $room['id_room']; ?>">Hapus</button>
                                        <?php } else { ?>
                                            <button class="button button--light-outline" type="button" disabled title="Ruangan memiliki riwayat reservasi">Hapus</button>
                                            <span class="table-subtext">Nonaktifkan ruangan ini</span>
                                        <?php } ?>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php foreach ($rooms as $room) {
            if ((int) $room['reservation_count'] === 0) { ?>
                <div class="modal fade" id="deleteRoom<?php echo (int) $room['id_room']; ?>" tabindex="-1" aria-labelledby="deleteRoomLabel<?php echo (int) $room['id_room']; ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="deleteRoomLabel<?php echo (int) $room['id_room']; ?>">Hapus ruangan?</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">Ruangan <strong><?php echo e($room['nama_room']); ?></strong> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.</div>
                            <div class="modal-footer">
                                <button type="button" class="button button--light-outline" data-bs-dismiss="modal">Kembali</button>
                                <form method="post" action="<?php echo e(appUrl('actions/room_action.php')); ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_room" value="<?php echo (int) $room['id_room']; ?>">
                                    <button class="button button--pink" type="submit">Ya, Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php }
        } ?>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
