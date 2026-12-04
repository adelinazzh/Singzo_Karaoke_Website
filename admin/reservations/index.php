<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$expiryUpdated = tandaiKedaluwarsa($pdo);
$notice = getFlash('admin_reservation_notice');
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$dateFrom = isset($_GET['tanggal_dari']) && is_string($_GET['tanggal_dari']) ? $_GET['tanggal_dari'] : '';
$dateTo = isset($_GET['tanggal_sampai']) && is_string($_GET['tanggal_sampai']) ? $_GET['tanggal_sampai'] : '';
$validStatuses = array('menunggu', 'dikonfirmasi', 'ditolak', 'dibatalkan', 'selesai');
$where = array('1 = 1');
$parameters = array();
$filterError = null;
$pageError = false;
$reservations = array();
$page = isset($_GET['page']) ? filter_var($_GET['page'], FILTER_VALIDATE_INT) : 1;
$page = $page && $page > 0 ? (int) $page : 1;
$perPage = 10;
$totalPages = 1;

if ($statusFilter !== '') {
    if (in_array($statusFilter, $validStatuses, true)) {
        $where[] = 'r.status = :status';
        $parameters[':status'] = $statusFilter;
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
if ($dateFrom !== '') {
    $where[] = 'r.tanggal_reservasi >= :tanggal_dari';
    $parameters[':tanggal_dari'] = $dateFrom;
}
if ($dateTo !== '') {
    $where[] = 'r.tanggal_reservasi <= :tanggal_sampai';
    $parameters[':tanggal_sampai'] = $dateTo;
}
if ($search !== '') {
    $where[] = '(r.booking_code LIKE :booking_code OR u.nama_lengkap LIKE :nama_lengkap)';
    $searchValue = '%' . substr($search, 0, 100) . '%';
    $parameters[':booking_code'] = $searchValue;
    $parameters[':nama_lengkap'] = $searchValue;
}

try {
    $whereSql = implode(' AND ', $where);
    $countStatement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM reservations r
         INNER JOIN customers u ON u.id_user = r.id_user
         WHERE ' . $whereSql
    );
    $countStatement->execute($parameters);
    $totalRows = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $listStatement = $pdo->prepare(
        'SELECT r.id_reservation, r.booking_code, r.tanggal_reservasi,
                r.jam_mulai, r.jam_selesai, r.total_harga, r.status, r.created_at,
                u.nama_lengkap, rooms.nama_room
         FROM reservations r
         INNER JOIN customers u ON u.id_user = r.id_user
         INNER JOIN rooms ON rooms.id_room = r.id_room
         WHERE ' . $whereSql . '
         ORDER BY r.created_at DESC, r.id_reservation DESC
         LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $key => $value) {
        $listStatement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStatement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $listStatement->execute();
    $reservations = $listStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat daftar reservasi admin: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Manajemen Reservasi';
$activeMenu = 'admin/reservations/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Manajemen Reservasi</h1><p>Tinjau permintaan dan kelola status reservasi pelanggan.</p></div>
    </div>
    <?php if (is_array($notice) && isset($notice['message'])) { ?>
        <div class="alert alert-<?php echo e($notice['type']); ?>" role="status" data-auto-dismiss><?php echo e($notice['message']); ?></div>
    <?php } ?>
    <?php if (!$expiryUpdated) { ?><div class="alert alert-danger" role="alert">Status reservasi kedaluwarsa belum dapat diperbarui.</div><?php } ?>
    <?php if ($filterError) { ?><div class="alert alert-warning" role="alert"><?php echo e($filterError); ?></div><?php } ?>
    <?php if ($pageError) { ?><div class="alert alert-danger" role="alert">Daftar reservasi belum dapat dimuat. Silakan coba kembali.</div><?php } ?>

    <section class="admin-card">
        <form class="filter-bar" method="get" action="<?php echo e(appUrl('admin/reservations/index.php')); ?>">
            <div class="filter-field">
                <label for="q">Kode booking atau pelanggan</label>
                <input class="form-control" type="search" name="q" id="q" maxlength="100" placeholder="Cari kode atau nama" value="<?php echo e($search); ?>">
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
            <a class="button button--light-outline" href="<?php echo e(appUrl('admin/reservations/index.php')); ?>">Reset</a>
        </form>

        <?php if (!$pageError && !$reservations) { ?>
            <div class="empty-state"><i class="bi bi-calendar-check" aria-hidden="true"></i><h2>Reservasi tidak ditemukan</h2><p>Coba sesuaikan kata kunci atau filter.</p></div>
        <?php } elseif (!$pageError) { ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Kode booking</th><th>Pelanggan</th><th>Ruangan & jadwal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation) { ?>
                            <tr>
                                <td><span class="room-admin-name"><?php echo e($reservation['booking_code']); ?></span><span class="table-subtext"><?php echo e(formatTanggalIndo($reservation['created_at'])); ?></span></td>
                                <td><?php echo e($reservation['nama_lengkap']); ?></td>
                                <td><span class="room-admin-name"><?php echo e($reservation['nama_room']); ?></span><span class="table-subtext"><?php echo e(formatTanggalIndo($reservation['tanggal_reservasi'])); ?></span><span class="table-subtext"><?php echo e(formatJam($reservation['jam_mulai'])); ?>-<?php echo e(formatJam($reservation['jam_selesai'])); ?></span></td>
                                <td><?php echo e(formatRupiah($reservation['total_harga'])); ?></td>
                                <td><span class="badge-status badge-status--<?php echo e($reservation['status']); ?>"><?php echo e(labelStatusReservasi($reservation['status'])); ?></span></td>
                                <td><a class="button button--light-outline" href="<?php echo e(appUrl('admin/reservations/detail.php?id_reservation=' . (int) $reservation['id_reservation'])); ?>">Detail</a></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPages > 1) {
                $query = $_GET;
                ?>
                <nav class="pagination" aria-label="Navigasi halaman reservasi">
                    <?php if ($page > 1) {
                        $query['page'] = $page - 1;
                        ?><a href="<?php echo e(appUrl('admin/reservations/index.php?' . http_build_query($query))); ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a><?php
                    } ?>
                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
                        $query['page'] = $pageNumber;
                        ?><a class="<?php echo $page === $pageNumber ? 'is-current' : ''; ?>" href="<?php echo e(appUrl('admin/reservations/index.php?' . http_build_query($query))); ?>" <?php echo $page === $pageNumber ? 'aria-current="page"' : ''; ?>><?php echo $pageNumber; ?></a><?php
                    } ?>
                    <?php if ($page < $totalPages) {
                        $query['page'] = $page + 1;
                        ?><a href="<?php echo e(appUrl('admin/reservations/index.php?' . http_build_query($query))); ?>" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php
                    } ?>
                </nav>
            <?php } ?>
        <?php } ?>
    </section>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
