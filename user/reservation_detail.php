<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$expiryUpdated = tandaiKedaluwarsa($pdo);
$reservationId = filter_input(INPUT_GET, 'id_reservation', FILTER_VALIDATE_INT);
$reservation = null;
$pageError = !$expiryUpdated;
$notice = getFlash('reservation_notice');

if ($reservationId && $reservationId > 0) {
    try {
        $statement = $pdo->prepare(
            'SELECT r.*, u.nama_lengkap, u.email, u.no_telepon, rooms.nama_room,
                    rooms.kapasitas_min, rooms.kapasitas_max
             FROM reservations r
             INNER JOIN customers u ON u.id_user = r.id_user
             INNER JOIN rooms ON rooms.id_room = r.id_room
             WHERE r.id_reservation = :id_reservation
               AND r.id_user = :id_user
             LIMIT 1'
        );
        $statement->execute(array(
            ':id_reservation' => $reservationId,
            ':id_user' => (int) $_SESSION['user_id']
        ));
        $reservation = $statement->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log('Gagal memuat detail reservasi pelanggan: ' . $exception->getMessage());
        $pageError = true;
    }
}

if (!$reservation && !$pageError) {
    http_response_code(404);
}

$pageTitle = $reservation ? 'Detail Reservasi' : 'Reservasi Tidak Ditemukan';
$activeMenu = 'user/my_reservations.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/user_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Detail Reservasi</h1><p>Informasi reservasi dan status terbaru.</p></div>
        <a class="button button--light-outline" href="<?php echo e(appUrl('user/my_reservations.php')); ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i>Kembali</a>
    </div>
    <?php if (is_string($notice) && $notice !== '') { ?><div class="alert alert-info" role="status" data-auto-dismiss><?php echo e($notice); ?></div><?php } ?>
    <?php if (!$expiryUpdated) { ?><div class="alert alert-danger" role="alert">Pembaruan status reservasi kedaluwarsa belum dapat dilakukan.</div><?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Detail reservasi belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (!$reservation) { ?>
        <div class="empty-state"><i class="bi bi-search" aria-hidden="true"></i><h1>Reservasi tidak ditemukan</h1><p>Data tidak tersedia atau bukan milik akun ini.</p><a class="button button--pink" href="<?php echo e(appUrl('user/my_reservations.php')); ?>">Kembali ke Reservasi Saya</a></div>
    <?php } else { ?>
        <section class="reservation-card">
            <div class="app-page-header">
                <div><span class="room-admin-type">KODE BOOKING</span><div class="reservation-code mt-2"><?php echo e($reservation['booking_code']); ?></div></div>
                <span class="badge-status badge-status--<?php echo e($reservation['status']); ?>"><?php echo e(labelStatusReservasi($reservation['status'])); ?></span>
            </div>
            <h2>Informasi pelanggan</h2>
            <div class="reservation-detail-grid">
                <div class="reservation-detail-item"><span>Nama</span><strong><?php echo e($reservation['nama_lengkap']); ?></strong></div>
                <div class="reservation-detail-item"><span>Email</span><strong><?php echo e($reservation['email']); ?></strong></div>
                <div class="reservation-detail-item"><span>Nomor telepon</span><strong><?php echo e($reservation['no_telepon']); ?></strong></div>
                <div class="reservation-detail-item"><span>Dibuat pada</span><strong><?php echo e(formatTanggalIndo($reservation['created_at'])); ?>, <?php echo e(formatJam($reservation['created_at'])); ?></strong></div>
            </div>
            <h2 class="mt-4">Informasi reservasi</h2>
            <div class="reservation-detail-grid">
                <div class="reservation-detail-item"><span>Ruangan</span><strong><?php echo e($reservation['nama_room']); ?></strong></div>
                <div class="reservation-detail-item"><span>Tanggal</span><strong><?php echo e(formatTanggalIndo($reservation['tanggal_reservasi'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Jam</span><strong><?php echo e(formatJam($reservation['jam_mulai'])); ?>-<?php echo e(formatJam($reservation['jam_selesai'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Durasi</span><strong><?php echo (int) $reservation['durasi_jam']; ?> jam</strong></div>
                <div class="reservation-detail-item"><span>Jumlah orang</span><strong><?php echo (int) $reservation['jumlah_orang']; ?> orang</strong></div>
                <div class="reservation-detail-item"><span>Harga per jam</span><strong><?php echo e(formatRupiah($reservation['harga_per_jam'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Total harga</span><strong><?php echo e(formatRupiah($reservation['total_harga'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Catatan</span><strong><?php echo $reservation['catatan_user'] !== null && $reservation['catatan_user'] !== '' ? nl2br(e($reservation['catatan_user'])) : 'Tidak ada'; ?></strong></div>
                <?php if ($reservation['catatan_admin'] !== null && $reservation['catatan_admin'] !== '') { ?>
                    <div class="reservation-detail-item"><span>Keterangan admin</span><strong><?php echo nl2br(e($reservation['catatan_admin'])); ?></strong></div>
                <?php } ?>
            </div>
            <div class="alert alert-info mt-4 mb-0" role="note">Pembayaran dilakukan di tempat saat kamu datang. <?php if ($reservation['status'] === 'dikonfirmasi') { ?>Pembatalan reservasi Dikonfirmasi harus dilakukan paling lambat 3 jam sebelum jam mulai.<?php } elseif ($reservation['status'] === 'menunggu') { ?>Reservasi Menunggu dapat dibatalkan sebelum jam mulai.<?php } ?></div>
            <?php if (userBolehBatalkan($reservation)) { ?>
                <div class="mt-4">
                    <button class="button button--light-outline" type="button" data-bs-toggle="modal" data-bs-target="#cancelReservation">Batalkan Reservasi</button>
                </div>
            <?php } ?>
        </section>
        <?php if (userBolehBatalkan($reservation)) { ?>
            <div class="modal fade" id="cancelReservation" tabindex="-1" aria-labelledby="cancelReservationLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header"><h2 class="modal-title fs-5" id="cancelReservationLabel">Batalkan reservasi?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                        <div class="modal-body">Reservasi <strong><?php echo e($reservation['booking_code']); ?></strong> akan berstatus Dibatalkan dan slot tersedia kembali.</div>
                        <div class="modal-footer">
                            <button type="button" class="button button--light-outline" data-bs-dismiss="modal">Kembali</button>
                            <form method="post" action="<?php echo e(appUrl('actions/reservation_action.php')); ?>">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="id_reservation" value="<?php echo (int) $reservation['id_reservation']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                                <button class="button button--pink" type="submit">Ya, Batalkan</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    <?php } ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
