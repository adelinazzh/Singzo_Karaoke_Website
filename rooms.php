<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$rooms = array();
$pageError = false;

try {
    $statement = $pdo->prepare(
        "SELECT r.id_room, r.nama_room, r.kapasitas_min, r.kapasitas_max,
                r.harga_per_jam, r.deskripsi, rt.nama_type
         FROM rooms r
         INNER JOIN room_types rt ON rt.id_type = r.id_type
         WHERE r.status = :status
         ORDER BY r.id_room ASC"
    );
    $statement->execute(array(':status' => 'aktif'));
    $rooms = $statement->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rooms as $index => $room) {
        $rooms[$index]['facilities'] = array_slice(getRoomFacilities($pdo, $room['id_room']), 0, 4);
    }
} catch (PDOException $exception) {
    error_log('Gagal memuat daftar ruangan: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Daftar Ruangan';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main class="public-page">
    <section class="public-page__hero">
        <div class="section__inner">
            <span class="eyebrow">Temukan ruang yang pas</span>
            <h1>Pilihan Ruangan</h1>
            <p>Lihat kapasitas, fasilitas, dan harga sebelum memilih jadwal karaoke.</p>
        </div>
    </section>
    <section class="section section--light">
        <div class="section__inner">
            <?php if ($pageError) { ?>
                <div class="alert alert-danger" role="alert">Daftar ruangan belum dapat dimuat. Silakan coba kembali.</div>
            <?php } elseif (!$rooms) { ?>
                <div class="empty-state"><i class="bi bi-music-note-list" aria-hidden="true"></i><h2>Belum ada ruangan aktif</h2><p>Silakan kembali lagi nanti untuk melihat pilihan ruangan.</p></div>
            <?php } else { ?>
                <div class="room-grid">
                    <?php foreach ($rooms as $room) { ?>
                        <article class="room-card">
                            <?php $roomGalleryVariant = 'card'; require __DIR__ . '/includes/room_gallery.php'; ?>
                            <div class="room-card__body">
                                <div class="room-card__topline">
                                    <h2><?php echo e($room['nama_room']); ?></h2>
                                    <span class="room-card__capacity"><i class="bi bi-people" aria-hidden="true"></i><?php echo e($room['kapasitas_min']); ?>-<?php echo e($room['kapasitas_max']); ?> orang</span>
                                </div>
                                <p class="room-card__description"><?php echo e($room['deskripsi']); ?></p>
                                <div class="room-card__price"><?php echo e(formatRupiah($room['harga_per_jam'])); ?><small> / jam</small></div>
                                <div class="room-card__facilities">
                                    <?php foreach ($room['facilities'] as $facility) { ?>
                                        <span class="facility-chip"><i class="bi <?php echo e($facility['ikon']); ?>" aria-hidden="true"></i><?php echo e($facility['nama_fasilitas']); ?></span>
                                    <?php } ?>
                                </div>
                                <div class="room-card__actions">
                                    <a class="button button--light-outline" href="<?php echo e(appUrl('room_detail.php?id_room=' . (int) $room['id_room'])); ?>">Lihat Detail</a>
                                    <a class="button button--pink" href="<?php echo e(appUrl(isset($_SESSION['user_id']) && $_SESSION['role'] === 'user' ? 'user/booking.php?id_room=' . (int) $room['id_room'] : 'auth/login.php')); ?>">Reservasi</a>
                                </div>
                            </div>
                        </article>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
