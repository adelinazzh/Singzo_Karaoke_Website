<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$page = isset($_GET['page']) ? filter_var($_GET['page'], FILTER_VALIDATE_INT) : 1;
$page = $page && $page > 0 ? (int) $page : 1;
$perPage = 10;
$customers = array();
$pageError = false;
$totalPages = 1;

try {
    $where = '1 = 1';
    $parameters = array();
    if ($search !== '') {
        $where .= ' AND (u.nama_lengkap LIKE :nama OR u.email LIKE :email)';
        $searchValue = '%' . substr($search, 0, 100) . '%';
        $parameters[':nama'] = $searchValue;
        $parameters[':email'] = $searchValue;
    }

    $countStatement = $pdo->prepare('SELECT COUNT(*) FROM customers u WHERE ' . $where);
    $countStatement->execute($parameters);
    $totalRows = (int) $countStatement->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $listStatement = $pdo->prepare(
        'SELECT u.id_user, u.nama_lengkap, u.email, u.no_telepon, u.created_at,
                (SELECT COUNT(*) FROM reservations r WHERE r.id_user = u.id_user) AS reservation_count
         FROM customers u
         WHERE ' . $where . '
         ORDER BY u.nama_lengkap ASC
         LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $key => $value) {
        $listStatement->bindValue($key, $value, PDO::PARAM_STR);
    }
    $listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $listStatement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $listStatement->execute();
    $customers = $listStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat daftar pelanggan admin: ' . $exception->getMessage());
    $pageError = true;
}

$pageTitle = 'Data Pelanggan';
$activeMenu = 'admin/customers/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header"><div><h1>Data Pelanggan</h1><p>Data pelanggan dan riwayat reservasi bersifat hanya-baca.</p></div></div>
    <section class="admin-card">
        <form class="filter-bar customer-filter" method="get" action="<?php echo e(appUrl('admin/customers/index.php')); ?>">
            <div class="filter-field"><label for="q">Nama atau email</label><input class="form-control" type="search" name="q" id="q" maxlength="100" placeholder="Cari pelanggan" value="<?php echo e($search); ?>"></div>
            <button class="button button--pink" type="submit">Cari</button>
            <a class="button button--light-outline" href="<?php echo e(appUrl('admin/customers/index.php')); ?>">Reset</a>
        </form>
        <?php if ($pageError) { ?>
            <div class="alert alert-danger" role="alert">Data pelanggan belum dapat dimuat. Silakan coba kembali.</div>
        <?php } elseif (!$customers) { ?>
            <div class="empty-state"><i class="bi bi-people" aria-hidden="true"></i><h2>Pelanggan tidak ditemukan</h2><p>Pelanggan yang terdaftar akan muncul di sini.</p></div>
        <?php } else { ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Nama pelanggan</th><th>Email</th><th>Nomor telepon</th><th>Reservasi</th><th>Bergabung</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($customers as $customer) { ?>
                            <tr>
                                <td><span class="room-admin-name"><?php echo e($customer['nama_lengkap']); ?></span></td>
                                <td><?php echo e($customer['email']); ?></td>
                                <td><?php echo e($customer['no_telepon']); ?></td>
                                <td><?php echo (int) $customer['reservation_count']; ?></td>
                                <td><?php echo e(formatTanggalIndo($customer['created_at'])); ?></td>
                                <td><a class="button button--light-outline" href="<?php echo e(appUrl('admin/customers/detail.php?id_user=' . (int) $customer['id_user'])); ?>">Lihat Detail</a></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalPages > 1) {
                $query = $_GET;
                ?>
                <nav class="pagination" aria-label="Navigasi halaman pelanggan">
                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++) {
                        $query['page'] = $pageNumber;
                        ?><a class="<?php echo $page === $pageNumber ? 'is-current' : ''; ?>" href="<?php echo e(appUrl('admin/customers/index.php?' . http_build_query($query))); ?>" <?php echo $page === $pageNumber ? 'aria-current="page"' : ''; ?>><?php echo $pageNumber; ?></a><?php
                    } ?>
                </nav>
            <?php } ?>
        <?php } ?>
    </section>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
