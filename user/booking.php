<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$rooms = array();
$pageError = false;
$errors = getFlash('booking_errors');
$notice = getFlash('booking_error');
$oldValues = getFlash('booking_form_old');

if (!is_array($errors)) {
    $errors = array();
}
if (!is_array($oldValues) && isset($_SESSION['booking_draft']) && is_array($_SESSION['booking_draft'])) {
    $oldValues = $_SESSION['booking_draft'];
}
if (!is_array($oldValues)) {
    $oldValues = array();
}

try {
    $statement = $pdo->prepare(
        "SELECT r.id_room, r.nama_room, r.kapasitas_min, r.kapasitas_max,
                r.harga_per_jam, rt.nama_type
         FROM rooms r
         INNER JOIN room_types rt ON rt.id_type = r.id_type
         WHERE r.status = :status
         ORDER BY r.id_room ASC"
    );
    $statement->execute(array(':status' => 'aktif'));
    $rooms = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat pilihan ruangan untuk reservasi: ' . $exception->getMessage());
    $pageError = true;
}

$today = new DateTime('today', new DateTimeZone('Asia/Jakarta'));
$maxDate = clone $today;
$maxDate->modify('+' . MAKS_HARI_DI_MUKA . ' days');
$initialRoom = isset($oldValues['id_room']) ? (int) $oldValues['id_room'] : (int) filter_input(INPUT_GET, 'id_room', FILTER_VALIDATE_INT);
$pageTitle = 'Buat Reservasi';
$activeMenu = 'user/booking.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/user_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Buat Reservasi</h1><p>Pilih ruangan dan jadwal untuk momen karaoke berikutnya.</p></div>
    </div>
    <?php if (is_string($notice) && $notice !== '') { ?><div class="alert alert-danger" role="alert"><?php echo e($notice); ?></div><?php } ?>
    <?php if ($errors) { ?><div class="alert alert-danger" role="alert"><ul class="auth-error-list"><?php foreach ($errors as $error) { ?><li><?php echo e($error); ?></li><?php } ?></ul></div><?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Pilihan ruangan belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (!$rooms) { ?>
        <div class="empty-state"><i class="bi bi-music-note-list" aria-hidden="true"></i><h2>Belum ada ruangan yang bisa dipesan</h2><p>Silakan kembali lagi nanti.</p><a class="button button--light-outline" href="<?php echo e(appUrl('rooms.php')); ?>">Lihat Ruangan</a></div>
    <?php } else { ?>
        <form id="booking-form" class="booking-layout" method="post" action="<?php echo e(appUrl('actions/reservation_action.php')); ?>" data-availability-url="<?php echo e(appUrl('actions/check_availability.php')); ?>">
            <section class="booking-form-card">
                <h2>Detail jadwal</h2>
                <input type="hidden" name="action" value="preview">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="id_room">Pilih ruangan</label>
                        <select class="form-select" name="id_room" id="id_room" required>
                            <option value="">Pilih ruangan</option>
                            <?php foreach ($rooms as $room) { ?>
                                <option value="<?php echo (int) $room['id_room']; ?>" data-price="<?php echo e($room['harga_per_jam']); ?>" data-capacity="<?php echo (int) $room['kapasitas_max']; ?>" <?php echo $initialRoom === (int) $room['id_room'] ? 'selected' : ''; ?>>
                                    <?php echo e($room['nama_room']); ?> (<?php echo e(formatRupiah($room['harga_per_jam'])); ?>/jam)
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="tanggal_reservasi">Tanggal reservasi</label>
                        <input class="form-control" type="date" name="tanggal_reservasi" id="tanggal_reservasi" min="<?php echo e($today->format('Y-m-d')); ?>" max="<?php echo e($maxDate->format('Y-m-d')); ?>" value="<?php echo e(isset($oldValues['tanggal_reservasi']) ? $oldValues['tanggal_reservasi'] : ''); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="jam_mulai">Jam mulai</label>
                        <select class="form-select" name="jam_mulai" id="jam_mulai" required>
                            <option value="">Pilih jam mulai</option>
                            <?php for ($hour = (int) substr(JAM_BUKA, 0, 2); $hour < (int) substr(JAM_TUTUP, 0, 2); $hour++) {
                                $timeValue = sprintf('%02d:00', $hour);
                                ?>
                                <option value="<?php echo e($timeValue); ?>" <?php echo isset($oldValues['jam_mulai']) && $oldValues['jam_mulai'] === $timeValue ? 'selected' : ''; ?>><?php echo e(str_replace(':', '.', $timeValue)); ?></option>
                            <?php } ?>
                        </select>
                        <span class="form-help">Jam selesai maksimal pukul 23.00.</span>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="durasi_jam">Durasi</label>
                        <select class="form-select" name="durasi_jam" id="durasi_jam" required>
                            <?php foreach (DURASI_PILIHAN as $duration) { ?>
                                <option value="<?php echo (int) $duration; ?>" <?php echo isset($oldValues['durasi_jam']) && (int) $oldValues['durasi_jam'] === $duration ? 'selected' : ''; ?>><?php echo (int) $duration; ?> jam</option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Jam selesai</label>
                        <div class="form-control bg-light" id="booking-end-preview" aria-live="polite">-</div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="jumlah_orang">Jumlah orang</label>
                        <input class="form-control" type="number" name="jumlah_orang" id="jumlah_orang" min="1" step="1" value="<?php echo e(isset($oldValues['jumlah_orang']) ? $oldValues['jumlah_orang'] : ''); ?>" placeholder="Contoh: 4" required>
                        <span class="form-help">Sesuaikan dengan kapasitas maksimum ruangan.</span>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="catatan_user">Catatan tambahan <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea class="form-control" name="catatan_user" id="catatan_user" rows="3" maxlength="5000" placeholder="Contoh: Kami akan merayakan ulang tahun."><?php echo e(isset($oldValues['catatan_user']) ? $oldValues['catatan_user'] : ''); ?></textarea>
                    </div>
                </div>

                <div class="availability-box">
                    <div class="availability-box__head"><h2>Ketersediaan per jam</h2><span class="room-admin-type">10.00-22.00</span></div>
                    <p id="availability-message" aria-live="polite">Pilih ruangan dan tanggal untuk melihat ketersediaan.</p>
                    <div class="schedule-grid" id="availability-grid" aria-busy="false"></div>
                </div>
            </section>

            <aside class="booking-summary-card">
                <h2>Ringkasan sementara</h2>
                <p class="booking-gallery-empty" id="booking-gallery-empty">Pilih ruangan untuk melihat foto.</p>
                <?php foreach ($rooms as $room) { ?>
                    <div class="booking-room-gallery" data-booking-room-gallery="<?php echo (int) $room['id_room']; ?>" hidden>
                        <?php $roomGalleryVariant = 'booking'; require __DIR__ . '/../includes/room_gallery.php'; ?>
                    </div>
                <?php } ?>
                <div class="booking-summary-line"><span>Tarif ruangan</span><strong id="booking-price-per-hour">Dihitung dari ruangan</strong></div>
                <div class="booking-summary-line"><span>Durasi</span><strong id="booking-duration-preview">Mengikuti pilihan</strong></div>
                <div class="booking-summary-total"><span>Perkiraan total</span><strong id="booking-total-preview">Rp0</strong></div>
                <p class="form-help mt-3">Harga akhir dihitung ulang oleh server saat reservasi disimpan.</p>
                <button class="button button--pink w-100 mt-3" type="submit">Lanjutkan ke Ringkasan <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                <div class="room-booking-card__note"><i class="bi bi-info-circle" aria-hidden="true"></i>Pembayaran dilakukan di tempat.</div>
            </aside>
        </form>
    <?php } ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
