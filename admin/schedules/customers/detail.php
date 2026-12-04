<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$userId = filter_input(INPUT_GET, 'id_user', FILTER_VALIDATE_INT);
$customer = null;
$reservations = array();
$pageError = false;

if ($userId && $userId > 0) {
    try {
        $customerStatement = $pdo->prepare(
            'SELECT id_user, nama_lengkap, email, no_telepon, created_at
             FROM customers
             WHERE id_user = :id_user
             LIMIT 1'
        );
        $customerStatement->execute(array(':id_user' => $userId));
        $customer = $customerStatement->fetch(PDO::FETCH_ASSOC);

        if ($customer) {
            $reservationStatement = $pdo->prepare(
                'SELECT r.id_reservation, r.booking_code, r.tanggal_reservasi,
                        r.jam_mulai, r.jam_selesai, r.total_harga, r.status, rooms.nama_room
                 FROM reservations r
                 INNER JOIN rooms ON rooms.id_room = r.id_room
                 WHERE r.id_user = :id_user
                 ORDER BY r.created_at DESC, r.id_reservation DESC'
            );
            $reservationStatement->execute(array(':id_user' => $userId));
            $reservations = $reservationStatement->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $exception) {
        error_log('Gagal memuat detail pelanggan admin: ' . $exception->getMessage());
        $pageError = true;
    }
}

if (!$customer && !$pageError) {
    http_response_code(404);
}

$pageTitle = $customer ? 'Detail Pelanggan' : 'Pelanggan Tidak Ditemukan';
$activeMenu = 'admin/customers/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Detail Pelanggan</h1><p>Data akun dan riwayat reservasi pelanggan.</p></div>
        <a class="button button--light-outline" href="<?php echo e(appUrl('admin/customers/index.php')); ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i>Kembali</a>
    </div>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Data pelanggan belum dapat dimuat. Silakan coba kembali.</div>
    <?php } elseif (!$customer) { ?>
        <div class="empty-state"><i class="bi bi-person-x" aria-hidden="true"></i><h2>Pelanggan tidak ditemukan</h2><p>Data pelanggan tidak tersedia.</p></div>
    <?php } else { ?>
        <section class="admin-card mb-4">
            <h2>Informasi akun</h2>
            <div class="reservation-detail-grid">
                <div class="reservation-detail-item"><span>Nama lengkap</span><strong><?php echo e($customer['nama_lengkap']); ?></strong></div>
                <div class="reservation-detail-item"><span>Email</span><strong><?php echo e($customer['email']); ?></strong></div>
                <div class="reservation-detail-item"><span>Nomor telepon</span><strong><?php echo e($customer['no_telepon']); ?></strong></div>
                <div class="reservation-detail-item"><span>Terdaftar</span><strong><?php echo e(formatTanggalIndo($customer['created_at'])); ?></strong></div>
            </div>
            <p class="form-help mb-0">Informasi pelanggan hanya-baca. Password tidak ditampilkan.</p>
        </section>
        <section class="admin-card">
            <h2>Riwayat reservasi</h2>
            <?php if (!$reservations) { ?>
                <div class="empty-state"><i class="bi bi-calendar2-heart" aria-hidden="true"></i><h2>Belum ada reservasi</h2><p>Riwayat pemesanan pelanggan akan tampil di sini.</p></div>
            <?php } else { ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Kode booking</th><th>Ruangan & jadwal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($reservations as $reservation) { ?>
                                <tr>
                                    <td><?php echo e($reservation['booking_code']); ?></td>
                                    <td><span class="room-admin-name"><?php echo e($reservation['nama_room']); ?></span><span class="table-subtext"><?php echo e(formatTanggalIndo($reservation['tanggal_reservasi'])); ?> · <?php echo e(formatJam($reservation['jam_mulai'])); ?>-<?php echo e(formatJam($reservation['jam_selesai'])); ?></span></td>
                                    <td><?php echo e(formatRupiah($reservation['total_harga'])); ?></td>
                                    <td><span class="badge-status badge-status--<?php echo e($reservation['status']); ?>"><?php echo e(labelStatusReservasi($reservation['status'])); ?></span></td>
                                    <td><a class="button button--light-outline" href="<?php echo e(appUrl('admin/reservations/detail.php?id_reservation=' . (int) $reservation['id_reservation'])); ?>">Detail</a></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
