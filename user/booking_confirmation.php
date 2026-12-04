<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$success = getFlash('booking_success');
$notice = getFlash('booking_notice');
$errorMessage = getFlash('booking_confirmation_error');
$draft = isset($_SESSION['booking_draft']) && is_array($_SESSION['booking_draft'])
    ? $_SESSION['booking_draft']
    : null;
$room = null;
$pageError = false;
$validationErrors = array();

if (is_array($success)) {
    try {
        $roomStatement = $pdo->prepare('SELECT nama_room FROM rooms WHERE id_room = :id_room LIMIT 1');
        $roomStatement->execute(array(':id_room' => $success['id_room']));
        $room = $roomStatement->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log('Gagal memuat nama ruangan pada konfirmasi sukses: ' . $exception->getMessage());
        $pageError = true;
    }
} elseif (is_array($draft)) {
    try {
        $roomStatement = $pdo->prepare(
            'SELECT id_room, nama_room, harga_per_jam, kapasitas_max, status
             FROM rooms
             WHERE id_room = :id_room
             LIMIT 1'
        );
        $roomStatement->execute(array(':id_room' => $draft['id_room']));
        $room = $roomStatement->fetch(PDO::FETCH_ASSOC);
        if (!$room || $room['status'] !== 'aktif') {
            $validationErrors[] = 'Ruangan tidak tersedia lagi. Silakan pilih ruangan lain.';
        } else {
            $validation = validateReservationFields($room, $draft);
            if ($validation['valid']) {
                if (isset($draft['harga_per_jam'])
                    && (float) $draft['harga_per_jam'] !== (float) $validation['data']['harga_per_jam']) {
                    $notice = 'Harga ruangan berubah. Ringkasan telah diperbarui, silakan periksa kembali.';
                }
                $_SESSION['booking_draft'] = $validation['data'];
                $draft = $validation['data'];
            } else {
                $validationErrors = $validation['errors'];
            }
        }
    } catch (PDOException $exception) {
        error_log('Gagal memuat ringkasan reservasi: ' . $exception->getMessage());
        $pageError = true;
    }
}

$pageTitle = is_array($success) ? 'Reservasi Berhasil' : 'Konfirmasi Reservasi';
$activeMenu = 'user/booking.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/user_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1><?php echo is_array($success) ? 'Reservasi Berhasil' : 'Konfirmasi Reservasi'; ?></h1><p>Periksa kembali informasi reservasi sebelum mengirim.</p></div>
    </div>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Ringkasan reservasi belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (is_array($success)) { ?>
        <section class="booking-success-card">
            <span class="booking-success-card__icon"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
            <h1>Reservasi terkirim</h1>
            <p>Reservasi <?php echo e($room ? $room['nama_room'] : 'ruangan'); ?> menunggu konfirmasi admin. Simpan kode booking berikut untuk mengenali reservasimu.</p>
            <div class="reservation-code"><?php echo e($success['booking_code']); ?></div>
            <p><span class="badge-status badge-status--menunggu">Menunggu Konfirmasi</span></p>
            <div class="reservation-detail-grid text-start">
                <div class="reservation-detail-item"><span>Tanggal</span><strong><?php echo e(formatTanggalIndo($success['tanggal_reservasi'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Jam</span><strong><?php echo e(formatJam($success['jam_mulai'])); ?>-<?php echo e(formatJam($success['jam_selesai'])); ?></strong></div>
                <div class="reservation-detail-item"><span>Durasi</span><strong><?php echo (int) $success['durasi_jam']; ?> jam</strong></div>
                <div class="reservation-detail-item"><span>Total harga</span><strong><?php echo e(formatRupiah($success['total_harga'])); ?></strong></div>
            </div>
            <p class="mt-3 mb-0">Pembayaran dilakukan di tempat saat kamu datang.</p>
            <div class="booking-success-actions">
                <a class="button button--pink" href="<?php echo e(appUrl('user/my_reservations.php')); ?>">Lihat Reservasi Saya</a>
                <a class="button button--light-outline" href="<?php echo e(appUrl('user/booking.php')); ?>">Buat Reservasi Lain</a>
            </div>
        </section>
    <?php } elseif ($draft && $room && !$validationErrors) { ?>
        <?php if (is_string($notice) && $notice !== '') { ?><div class="alert alert-warning" role="status"><?php echo e($notice); ?></div><?php } ?>
        <?php if (is_string($errorMessage) && $errorMessage !== '') { ?><div class="alert alert-danger" role="alert"><?php echo e($errorMessage); ?></div><?php } ?>
        <div class="booking-layout">
            <section class="reservation-card">
                <h2>Ringkasan reservasi</h2>
                <div class="reservation-detail-grid">
                    <div class="reservation-detail-item"><span>Ruangan</span><strong><?php echo e($room['nama_room']); ?></strong></div>
                    <div class="reservation-detail-item"><span>Tanggal</span><strong><?php echo e(formatTanggalIndo($draft['tanggal_reservasi'])); ?></strong></div>
                    <div class="reservation-detail-item"><span>Jam mulai</span><strong><?php echo e(formatJam($draft['jam_mulai'])); ?></strong></div>
                    <div class="reservation-detail-item"><span>Jam selesai</span><strong><?php echo e(formatJam($draft['jam_selesai'])); ?></strong></div>
                    <div class="reservation-detail-item"><span>Durasi</span><strong><?php echo (int) $draft['durasi_jam']; ?> jam</strong></div>
                    <div class="reservation-detail-item"><span>Jumlah orang</span><strong><?php echo (int) $draft['jumlah_orang']; ?> orang</strong></div>
                    <div class="reservation-detail-item"><span>Harga per jam</span><strong><?php echo e(formatRupiah($draft['harga_per_jam'])); ?></strong></div>
                    <div class="reservation-detail-item"><span>Total harga</span><strong><?php echo e(formatRupiah($draft['total_harga'])); ?></strong></div>
                    <div class="reservation-detail-item"><span>Catatan</span><strong><?php echo $draft['catatan_user'] !== '' ? nl2br(e($draft['catatan_user'])) : 'Tidak ada'; ?></strong></div>
                </div>
                <div class="alert alert-info mt-4 mb-0" role="status"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Pembayaran dilakukan di tempat saat kamu datang.</div>
                <form class="booking-success-actions" method="post" action="<?php echo e(appUrl('actions/reservation_action.php')); ?>">
                    <input type="hidden" name="action" value="confirm">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                    <a class="button button--light-outline" href="<?php echo e(appUrl('user/booking.php')); ?>">Kembali / Edit</a>
                    <button class="button button--pink" type="submit">Konfirmasi Reservasi</button>
                </form>
            </section>
            <aside class="booking-summary-card">
                <h2>Total yang perlu dibayar</h2>
                <div class="booking-summary-line"><span><?php echo e(formatRupiah($draft['harga_per_jam'])); ?> x <?php echo (int) $draft['durasi_jam']; ?> jam</span><strong><?php echo e(formatRupiah($draft['total_harga'])); ?></strong></div>
                <div class="booking-summary-total"><span>Total</span><strong><?php echo e(formatRupiah($draft['total_harga'])); ?></strong></div>
                <p class="form-help mt-3">Belum ada pembayaran online. Pembayaran dilakukan di tempat.</p>
            </aside>
        </div>
    <?php } else { ?>
        <div class="empty-state"><i class="bi bi-clipboard-check" aria-hidden="true"></i><h2>Belum ada ringkasan reservasi</h2>
            <?php if ($validationErrors) { ?>
                <ul class="auth-error-list text-start"><?php foreach ($validationErrors as $error) { ?><li><?php echo e($error); ?></li><?php } ?></ul>
            <?php } else { ?>
                <p>Isi formulir reservasi terlebih dahulu untuk melihat ringkasan.</p>
            <?php } ?>
            <a class="button button--pink mt-3" href="<?php echo e(appUrl('user/booking.php')); ?>">Kembali ke Form Reservasi</a>
        </div>
    <?php } ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
