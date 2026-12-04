<?php

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/admin_check.php';
require_once __DIR__ . '/../../config/database.php';

$roomTypes = array();
$facilityList = array();
$pageError = false;
$errors = getFlash('room_errors');
$oldValues = getFlash('room_old');

if (!is_array($errors)) {
    $errors = array();
}

try {
    $typeStatement = $pdo->prepare('SELECT id_type, nama_type FROM room_types ORDER BY id_type ASC');
    $typeStatement->execute();
    $roomTypes = $typeStatement->fetchAll(PDO::FETCH_ASSOC);

    $facilityStatement = $pdo->prepare('SELECT id_facility, nama_fasilitas, ikon FROM facilities ORDER BY id_facility ASC');
    $facilityStatement->execute();
    $facilityList = $facilityStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('Gagal memuat pilihan form ruangan: ' . $exception->getMessage());
    $pageError = true;
}

$roomData = array(
    'nama_room' => '',
    'id_type' => '',
    'kapasitas_min' => '',
    'kapasitas_max' => '',
    'harga_per_jam' => '',
    'deskripsi' => '',
    'status' => 'aktif'
);
$selectedFacilityIds = array();
if (is_array($oldValues)) {
    $roomData = array_merge($roomData, $oldValues);
    $selectedFacilityIds = isset($oldValues['facilities']) && is_array($oldValues['facilities'])
        ? array_map('intval', $oldValues['facilities'])
        : array();
}
$roomFormAction = 'create';
$pageTitle = 'Tambah Ruangan';
$activeMenu = 'admin/rooms/index.php';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header">
        <div><h1>Tambah Ruangan</h1><p>Lengkapi detail ruangan dan pilih fasilitasnya.</p></div>
    </div>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Form ruangan belum dapat dimuat. Silakan coba kembali.</div>
    <?php } else { ?>
        <?php if ($errors) { ?><div class="alert alert-danger" role="alert"><ul class="auth-error-list"><?php foreach ($errors as $error) { ?><li><?php echo e($error); ?></li><?php } ?></ul></div><?php } ?>
        <section class="admin-card">
            <?php require __DIR__ . '/../../includes/room_form.php'; ?>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
