<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$expiryUpdated = tandaiKedaluwarsa($pdo);
$reservationId = filter_input(INPUT_GET, 'id_reservation', FILTER_VALIDATE_INT);
$reservation = null;
$pageError = !$expiryUpdated;
$notice = getFlash('admin_reservation_notice');

if ($reservationId && $reservationId > 0) {
    try {
        $statement = $pdo->prepare(
            'SELECT r.*, u.nama_lengkap, u.email, u.no_telepon, rooms.nama_room,
                    rooms.kapasitas_min, rooms.kapasitas_max
             FROM reservations r
             INNER JOIN customers u ON u.id_user = r.id_user
             INNER JOIN rooms ON rooms.id_room = r.id_room
             WHERE r.id_reservation = :id_reservation
             LIMIT 1'
        );
        $statement->execute(array(':id_reservation' => $reservationId));
        $reservation = $statement->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log('Gagal memuat detail reservasi admin: ' . $exception->getMessage());
        $pageError = true;
    }
}

if (!$reservation && !$pageError) {
    http_response_code(404);
}

$availableActions = array();
if ($reservation && $reservation['status'] === 'menunggu') {
    $start = new DateTime(
        $reservation['tanggal_reservasi'] . ' ' . $reservation['jam_mulai'],
        new DateTimeZone('Asia/Jakarta')
    );
    if ($start > new DateTime('now', new DateTimeZone('Asia/Jakarta'))) {
        $availableActions[] = array('confirm', 'Konfirmasi', 'Konfirmasi reservasi?', 'Jadwal akan menjadi aktif dan memblokir slot ruangan.', false);
    }
    $availableActions[] = array('reject', 'Tolak', 'Tolak reservasi?', 'Reservasi akan ditolak dan slot tersedia kembali.', true);
    $availableActions[] = array('cancel', 'Batalkan', 'Batalkan reservasi?', 'Reservasi akan dibatalkan dan slot tersedia kembali.', false);
} elseif ($reservation && $reservation['status'] === 'dikonfirmasi') {
    $end = new DateTime(
        $reservation['tanggal_reservasi'] . ' ' . $reservation['jam_selesai'],
        new DateTimeZone('Asia/Jakarta')
    );
    $availableActions[] = array('cancel', 'Batalkan', 'Batalkan reservasi?', 'Pembatalan oleh admin akan membebaskan slot. Catatan wajib diisi.', true);
    if ($end <= new DateTime('now', new DateTimeZone('Asia/Jakarta'))) {
        $availableActions[] = array('complete', 'Tandai Selesai', 'Tandai reservasi selesai?', 'Status Selesai tidak dapat diubah kembali.', false);
    }
}

$pageTitle = $reservation ? 'Detail Reservasi' : 'Reservasi Tidak Ditemukan';
$activeMenu = 'admin/reservations/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Detail Reservasi</h1><p>Periksa data pelanggan, jadwal, dan kelola statusnya.</p></div>
        <a class="button button--light-outline" href="<?php echo e(appUrl('admin/reservations/index.php')); ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i>Kembali</a>
    </div>
    <?php if (is_array($notice) && isset($notice['message'])) { ?><div class="alert alert-<?php echo e($notice['type']); ?>" role="status" data-auto-dismiss><?php echo e($notice['message']); ?></div><?php } ?>
    <?php if (!$expiryUpdated) { ?><div class="alert alert-danger" role="alert">Status reservasi kedaluwarsa belum dapat diperbarui.</div><?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Detail reservasi belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (!$reservation) { ?>
        <div class="empty-state"><i class="bi bi-search" aria-hidden="true"></i><h2>Reservasi tidak ditemukan</h2><p>Data reservasi tidak tersedia.</p><a class="button button--pink" href="<?php echo e(appUrl('admin/reservations/index.php')); ?>">Kembali ke daftar reservasi</a></div>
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
                <div class="reservation-detail-item"><span>Jumlah orang</span><strong><?php echo (int) $reservation['jumlah_orang']; ?> orang (kapasitas <?php echo (int) $reservation['kapasitas_min']; ?>-<?php echo (int) $reservation['kapasitas_max']; ?>)</strong></div>
                <div class="reservation-detail-item"><span>Tarif per jam</span><strong><?php echo e(formatRupiah($reservation['harga_per_jam'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Total harga</span><strong><?php echo e(formatRupiah($reservation['total_harga'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Catatan pelanggan</span><strong><?php echo $reservation['catatan_user'] !== null && $reservation['catatan_user'] !== '' ? nl2br(e($reservation['catatan_user'])) : 'Tidak ada'; ?></strong></div>
                <?php if ($reservation['catatan_admin'] !== null && $reservation['catatan_admin'] !== '') { ?>
                    <div class="reservation-detail-item"><span>Catatan admin</span><strong><?php echo nl2br(e($reservation['catatan_admin'])); ?></strong></div>
                <?php } ?>
                <div class="reservation-detail-item"><span>Status diubah pada</span><strong><?php echo $reservation['status_diubah_pada'] ? e(formatTanggalIndo($reservation['status_diubah_pada'])) . ', ' . e(formatJam($reservation['status_diubah_pada'])) : 'Belum pernah diubah'; ?></strong></div>
            </div>
            <div class="alert alert-info mt-4 mb-0" role="note">Pembayaran dilakukan di tempat. Reservasi Menunggu yang belum diproses sampai jam mulai otomatis dibatalkan.</div>
            <?php if ($availableActions) { ?>
                <div class="reservation-admin-actions mt-4">
                    <?php foreach ($availableActions as $actionDefinition) { ?>
                        <button class="button <?php echo $actionDefinition[0] === 'confirm' ? 'button--pink' : 'button--light-outline'; ?>" type="button" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo e($actionDefinition[0]); ?>"><?php echo e($actionDefinition[1]); ?></button>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <p class="form-help mt-4 mb-0">Tidak ada aksi status yang dapat dilakukan untuk reservasi ini.</p>
            <?php } ?>
        </section>
        <?php foreach ($availableActions as $actionDefinition) { ?>
            <div class="modal fade" id="statusModal<?php echo e($actionDefinition[0]); ?>" tabindex="-1" aria-labelledby="statusModalTitle<?php echo e($actionDefinition[0]); ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="post" action="<?php echo e(appUrl('admin/reservations/action.php')); ?>">
                            <div class="modal-header"><h2 class="modal-title fs-5" id="statusModalTitle<?php echo e($actionDefinition[0]); ?>"><?php echo e($actionDefinition[2]); ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                            <div class="modal-body">
                                <p><?php echo e($actionDefinition[3]); ?> Kode booking <strong><?php echo e($reservation['booking_code']); ?></strong>.</p>
                                <?php if ($actionDefinition[4]) { ?>
                                    <label class="form-label" for="catatanAdmin<?php echo e($actionDefinition[0]); ?>">Catatan admin</label>
                                    <textarea class="form-control" name="catatan_admin" id="catatanAdmin<?php echo e($actionDefinition[0]); ?>" rows="3" maxlength="5000" placeholder="Tuliskan alasan untuk pelanggan." required></textarea>
                                <?php } elseif ($actionDefinition[0] === 'cancel') { ?>
                                    <label class="form-label" for="catatanAdminCancel">Catatan admin <span class="text-muted fw-normal">(opsional)</span></label>
                                    <textarea class="form-control" name="catatan_admin" id="catatanAdminCancel" rows="3" maxlength="5000" placeholder="Tambahkan keterangan pembatalan bila diperlukan."></textarea>
                                <?php } ?>
                                <input type="hidden" name="action" value="<?php echo e($actionDefinition[0]); ?>">
                                <input type="hidden" name="id_reservation" value="<?php echo (int) $reservation['id_reservation']; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                            </div>
                            <div class="modal-footer"><button class="button button--light-outline" type="button" data-bs-dismiss="modal">Kembali</button><button class="button button--pink" type="submit">Ya, <?php echo e($actionDefinition[1]); ?></button></div>
                        </form>
                    </div>
                </div>
            </div>
        <?php } ?>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
