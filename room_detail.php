<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$room = null;
$facilities = array();
$pageError = false;
$roomId = filter_input(INPUT_GET, 'id_room', FILTER_VALIDATE_INT);

if ($roomId && $roomId > 0) {
    try {
        $statement = $pdo->prepare(
            "SELECT r.id_room, r.nama_room, r.kapasitas_min, r.kapasitas_max,
                    r.harga_per_jam, r.deskripsi, rt.nama_type
             FROM rooms r
             INNER JOIN room_types rt ON rt.id_type = r.id_type
             WHERE r.id_room = :id_room AND r.status = :status
             LIMIT 1"
        );
        $statement->execute(array(':id_room' => $roomId, ':status' => 'aktif'));
        $room = $statement->fetch(PDO::FETCH_ASSOC);
        if ($room) {
            $facilities = getRoomFacilities($pdo, $roomId);
        }
    } catch (PDOException $exception) {
        error_log('Gagal memuat detail ruangan: ' . $exception->getMessage());
        $pageError = true;
    }
}

if (!$room && !$pageError) {
    http_response_code(404);
}

$pageTitle = $room ? $room['nama_room'] : 'Ruangan Tidak Ditemukan';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main class="public-page">
    <?php if ($pageError) { ?>
        <section class="section section--light">
            <div class="section__inner"><div class="alert alert-danger" role="alert">Detail ruangan belum dapat dimuat. Silakan coba kembali.</div></div>
        </section>
    <?php } elseif (!$room) { ?>
        <section class="section section--light">
            <div class="section__inner">
                <div class="empty-state">
                    <i class="bi bi-music-note-list" aria-hidden="true"></i>
                    <h1>Ruangan tidak ditemukan</h1>
                    <p>Ruangan mungkin sudah tidak aktif atau tautannya tidak valid.</p>
                    <a class="button button--pink" href="<?php echo e(appUrl('rooms.php')); ?>">Kembali ke daftar ruangan</a>
                </div>
            </div>
        </section>
    <?php } else {
        ?>
        <section class="public-page__hero public-page__hero--compact">
            <div class="section__inner">
                <a class="back-link" href="<?php echo e(appUrl('rooms.php')); ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Semua ruangan</a>
                <h1><?php echo e($room['nama_room']); ?></h1>
                <p><?php echo e($room['nama_type']); ?> room untuk kapasitas <?php echo e($room['kapasitas_min']); ?>-<?php echo e($room['kapasitas_max']); ?> orang.</p>
            </div>
        </section>
        <section class="section section--light">
            <div class="section__inner room-detail-layout">
                <div class="room-detail-main">
                    <?php $roomGalleryVariant = 'detail'; require __DIR__ . '/includes/room_gallery.php'; ?>
                    <article class="detail-panel">
                        <span class="eyebrow">Tentang ruangan</span>
                        <h2><?php echo e($room['nama_room']); ?></h2>
                        <p><?php echo nl2br(e($room['deskripsi'])); ?></p>
                        <div class="detail-facts">
                            <div><i class="bi bi-people" aria-hidden="true"></i><span>Kapasitas</span><strong><?php echo e($room['kapasitas_min']); ?>-<?php echo e($room['kapasitas_max']); ?> orang</strong></div>
                            <div><i class="bi bi-clock" aria-hidden="true"></i><span>Jam operasional</span><strong>Setiap hari, 10.00-23.00</strong></div>
                        </div>
                    </article>
                    <article class="detail-panel">
                        <span class="eyebrow">Yang tersedia</span>
                        <h2>Fasilitas ruangan</h2>
                        <div class="facility-list">
                            <?php foreach ($facilities as $facility) { ?>
                                <div class="facility-list__item"><span><i class="bi <?php echo e($facility['ikon']); ?>" aria-hidden="true"></i></span><?php echo e($facility['nama_fasilitas']); ?></div>
                            <?php } ?>
                        </div>
                    </article>
                    <article class="detail-panel">
                        <span class="eyebrow">Sebelum bernyanyi</span>
                        <h2>Aturan penggunaan</h2>
                        <ul class="room-rules">
                            <li>Gunakan ruangan sesuai kapasitas maksimum yang tercantum.</li>
                            <li>Durasi reservasi tersedia mulai 1 sampai 4 jam.</li>
                            <li>Reservasi mengikuti jam operasional, pukul 10.00-23.00.</li>
                            <li>Pembayaran dilakukan di tempat saat datang ke kasir.</li>
                        </ul>
                    </article>
                </div>
                <aside class="room-booking-card">
                    <span class="room-booking-card__label">Tarif per jam</span>
                    <div class="room-booking-card__price"><?php echo e(formatRupiah($room['harga_per_jam'])); ?><small> / jam</small></div>
                    <p>Harga akhir dihitung berdasarkan durasi yang dipilih saat reservasi.</p>
                    <a class="button button--pink" href="<?php echo e(appUrl(isset($_SESSION['user_id']) && $_SESSION['role'] === 'user' ? 'user/booking.php?id_room=' . (int) $room['id_room'] : 'auth/login.php')); ?>">
                        Pilih Jadwal / Reservasi <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    <div class="room-booking-card__note"><i class="bi bi-info-circle" aria-hidden="true"></i>Pembayaran dilakukan di tempat.</div>
                </aside>
            </div>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
