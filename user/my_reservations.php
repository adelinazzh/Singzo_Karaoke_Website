<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$expiryUpdated = tandaiKedaluwarsa($pdo);
$filterError = null;
$notice = getFlash('reservation_notice');
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$dateFrom = isset($_GET['tanggal_dari']) && is_string($_GET['tanggal_dari']) ? $_GET['tanggal_dari'] : '';
$dateTo = isset($_GET['tanggal_sampai']) && is_string($_GET['tanggal_sampai']) ? $_GET['tanggal_sampai'] : '';
$validStatuses = array('menunggu', 'dikonfirmasi', 'ditolak', 'dibatalkan', 'selesai');
$where = array('r.id_user = :id_user');
$params = array(':id_user' => (int) $_SESSION['user_id']);

if ($statusFilter !== '') {
    if (in_array($statusFilter, $validStatuses, true)) {
        $where[] = 'r.status = :status';
        $params[':status'] = $statusFilter;
    } else {
        $filterError = 'Filter status tidak valid.';
        $statusFilter = '';
    }
}
if ($dateFrom !== '' && !validCalendarDate($dateFrom)) {
    $filterError = 'Tanggal awal filter tidak valid.';
    $dateFrom = '';
}
if ($dateTo !== '' && !validCalendarDate($dateTo)) {
    $filterError = 'Tanggal akhir filter tidak valid.';
    $dateTo = '';
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $filterError = 'Tanggal awal tidak boleh melewati tanggal akhir.';
    $dateFrom = '';
    $dateTo = '';
}
if ($search !== '') {
    $where[] = 'r.booking_code LIKE :booking_code';
    $params[':booking_code'] = '%' . substr($search, 0, 10) . '%';
}
if ($dateFrom !== '') {
    $where[] = 'r.tanggal_reservasi >= :tanggal_dari';
    $params[':tanggal_dari'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'r.tanggal_reservasi <= :tanggal_sampai';
    $params[':tanggal_sampai'] = $dateTo;
}

$page = isset($_GET['page']) ? filter_var($_GET['page'], FILTER_VALIDATE_INT) : 1;
$page = $page && $page > 0 ? (int) $page : 1;
$perPage = 10;
$reservations = array();
$totalPages = 1;
$pageError = !$expiryUpdated;

try {
    $whereSql = implode(' AND ', $where);
    $countStatement = $pdo->prepare('SELECT COUNT(*) FROM reservations r WHERE ' . $whereSql);
    $countStatement->execute($params);
    $totalRows = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $listStatement = $pdo->prepare(
        'SELECT r.id_reservation, r.booking_code, r.tanggal_reservasi, r.jam_mulai,
                r.jam_selesai, r.durasi_jam, r.total_harga, r.status, r.created_at,
                rooms.nama_room
         FROM reservations r
         INNER JOIN rooms ON rooms.id_room = r.id_room
         WHERE ' . $whereSql . '
         ORDER BY r.created_at DESC, r.id_reservation DESC
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $listStatement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $listStatement->execute();
    $reservations = $listStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat reservasi pelanggan: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Reservasi Saya';
$activeMenu = 'user/my_reservations.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/user_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Reservasi Saya</h1><p>Lihat status dan detail reservasi dari akunmu.</p></div>
        <a class="button button--pink" href="<?php echo e(appUrl('user/booking.php')); ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i>Buat Reservasi</a>
    </div>
    <?php if (is_string($notice) && $notice !== '') { ?><div class="alert alert-info" role="status" data-auto-dismiss><?php echo e($notice); ?></div><?php } ?>
    <?php if ($filterError) { ?><div class="alert alert-warning" role="alert"><?php echo e($filterError); ?></div><?php } ?>
    <?php if (!$expiryUpdated) { ?><div class="alert alert-danger" role="alert">Pembaruan status reservasi kedaluwarsa belum dapat dilakukan.</div><?php } ?>
    <?php if ($pageError && $expiryUpdated) { ?><div class="alert alert-danger" role="alert">Daftar reservasi belum dapat dimuat. Silakan coba kembali.</div><?php } ?>

    <section class="admin-card">
        <form class="filter-bar" method="get" action="<?php echo e(appUrl('user/my_reservations.php')); ?>">
            <div class="filter-field">
                <label for="q">Kode booking</label>
                <input class="form-control" type="search" name="q" id="q" maxlength="10" placeholder="Contoh: B5KL7M" value="<?php echo e($search); ?>">
            </div>
            <div class="filter-field">
                <label for="status">Status</label>
                <select class="form-select" name="status" id="status">
                    <option value="">Semua status</option>
                    <?php foreach ($validStatuses as $status) { ?>
                        <option value="<?php echo e($status); ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>><?php echo e(labelStatusReservasi($status)); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="tanggal_dari">Tanggal dari</label>
                <input class="form-control" type="date" name="tanggal_dari" id="tanggal_dari" value="<?php echo e($dateFrom); ?>">
            </div>
            <div class="filter-field">
                <label for="tanggal_sampai">Tanggal sampai</label>
                <input class="form-control" type="date" name="tanggal_sampai" id="tanggal_sampai" value="<?php echo e($dateTo); ?>">
            </div>
            <button class="button button--pink" type="submit">Filter</button>
            <a class="button button--light-outline" href="<?php echo e(appUrl('user/my_reservations.php')); ?>">Reset</a>
        </form>

        <?php if ($pageError) { ?>
            <div class="alert alert-danger mb-0" role="alert">Data reservasi tidak tersedia saat ini.</div>
        <?php } elseif (!$reservations) { ?>
            <div class="empty-state"><i class="bi bi-calendar2-heart" aria-hidden="true"></i><h2>Belum ada reservasi</h2><p>Reservasi yang kamu buat akan muncul di halaman ini.</p><a class="button button--pink" href="<?php echo e(appUrl('user/booking.php')); ?>">Buat Reservasi Pertama</a></div>
        <?php } else { ?>
            <div class="admin-table-wrap">
                <table class="admin-table reservation-table">
                    <thead><tr><th>Kode booking</th><th>Ruangan & jadwal</th><th>Total</th><th>Status</th><th>Dipesan pada</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation) { ?>
                            <tr>
                                <td><span class="room-admin-name"><?php echo e($reservation['booking_code']); ?></span></td>
                                <td>
                                    <span class="room-admin-name"><?php echo e($reservation['nama_room']); ?></span>
                                    <span class="table-subtext"><?php echo e(formatTanggalIndo($reservation['tanggal_reservasi'])); ?></span>
                                    <span class="table-subtext"><?php echo e(formatJam($reservation['jam_mulai'])); ?>-<?php echo e(formatJam($reservation['jam_selesai'])); ?> · <?php echo (int) $reservation['durasi_jam']; ?> jam</span>
                                </td>
                                <td><?php echo e(formatRupiah($reservation['total_harga'])); ?></td>
                                <td><span class="badge-status badge-status--<?php echo e($reservation['status']); ?>"><?php echo e(labelStatusReservasi($reservation['status'])); ?></span></td>
                                <td><?php echo e(formatTanggalIndo($reservation['created_at'])); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="button button--light-outline" href="<?php echo e(appUrl('user/reservation_detail.php?id_reservation=' . (int) $reservation['id_reservation'])); ?>">Detail</a>
                                        <?php if (userBolehBatalkan($reservation)) { ?>
                                            <button class="button button--light-outline" type="button" data-bs-toggle="modal" data-bs-target="#cancelReservation<?php echo (int) $reservation['id_reservation']; ?>">Batalkan</button>
                                        <?php } ?>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php foreach ($reservations as $reservation) {
                if (userBolehBatalkan($reservation)) { ?>
                    <div class="modal fade" id="cancelReservation<?php echo (int) $reservation['id_reservation']; ?>" tabindex="-1" aria-labelledby="cancelReservationLabel<?php echo (int) $reservation['id_reservation']; ?>" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header"><h2 class="modal-title fs-5" id="cancelReservationLabel<?php echo (int) $reservation['id_reservation']; ?>">Batalkan reservasi?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                                <div class="modal-body">Reservasi <strong><?php echo e($reservation['booking_code']); ?></strong> akan dibatalkan.</div>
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
                <?php }
            } ?>
            <?php if ($totalPages > 1) {
                $query = $_GET;
                ?>
                <nav class="pagination" aria-label="Navigasi halaman reservasi">
                    <?php if ($page > 1) {
                        $query['page'] = $page - 1;
                        ?>
                        <a href="<?php echo e(appUrl('user/my_reservations.php?' . http_build_query($query))); ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                    <?php } ?>
                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
                        $query['page'] = $pageNumber;
                        ?>
                        <a class="<?php echo $page === $pageNumber ? 'is-current' : ''; ?>" href="<?php echo e(appUrl('user/my_reservations.php?' . http_build_query($query))); ?>" <?php echo $page === $pageNumber ? 'aria-current="page"' : ''; ?>><?php echo $pageNumber; ?></a>
                    <?php } ?>
                    <?php if ($page < $totalPages) {
                        $query['page'] = $page + 1;
                        ?>
                        <a href="<?php echo e(appUrl('user/my_reservations.php?' . http_build_query($query))); ?>" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                    <?php } ?>
                </nav>
            <?php } ?>
        <?php } ?>
    </section>
    <div class="alert alert-info mt-3" role="note">Pembatalan: reservasi Menunggu dapat dibatalkan sebelum jam mulai. Reservasi Dikonfirmasi dapat dibatalkan paling lambat 3 jam sebelum jam mulai. Pembayaran dilakukan di tempat.</div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
