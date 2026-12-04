<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$errors = getFlash('profile_errors');
$notice = getFlash('profile_notice');
$oldValues = getFlash('profile_old');
$profile = null;
$pageError = false;

if (!is_array($errors)) {
    $errors = array();
}

try {
    $statement = $pdo->prepare(
        'SELECT nama_lengkap, email, no_telepon, created_at
         FROM customers
         WHERE id_user = :id_user
         LIMIT 1'
    );
    $statement->execute(array(':id_user' => (int) $_SESSION['user_id']));
    $profile = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$profile) {
        $pageError = true;
    }
} catch (PDOException $exception) {
    error_log('Gagal memuat profil pelanggan: ' . $exception->getMessage());
    $pageError = true;
}

if (is_array($oldValues) && $profile) {
    $profile = array_merge($profile, $oldValues);
}

$pageTitle = 'Profil Saya';
$activeMenu = 'user/profile.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/user_sidebar.php';
?>
<main class="app-content">
    <div class="app-page-header"><div><h1>Profil Saya</h1><p>Kelola informasi kontak dan keamanan akunmu.</p></div></div>
    <?php if (is_string($notice) && $notice !== '') { ?><div class="alert alert-success" role="status" data-auto-dismiss><?php echo e($notice); ?></div><?php } ?>
    <?php if ($errors) { ?><div class="alert alert-danger" role="alert"><ul class="auth-error-list"><?php foreach ($errors as $error) { ?><li><?php echo e($error); ?></li><?php } ?></ul></div><?php } ?>
    <?php if ($pageError) { ?>
        <div class="alert alert-danger" role="alert">Profil belum dapat dimuat. Silakan coba kembali.</div>
    <?php } else { ?>
        <section class="admin-card profile-card">
            <div class="profile-account-meta"><i class="bi bi-person-circle" aria-hidden="true"></i><span>Akun dibuat pada <strong><?php echo e(formatTanggalIndo($profile['created_at'])); ?></strong></span></div>
            <form method="post" action="<?php echo e(appUrl('actions/profile_action.php')); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                <h2>Informasi akun</h2>
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                        <input class="form-control" type="text" name="nama_lengkap" id="nama_lengkap" maxlength="100" value="<?php echo e($profile['nama_lengkap']); ?>" autocomplete="name" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="no_telepon">Nomor telepon</label>
                        <input class="form-control" type="tel" name="no_telepon" id="no_telepon" maxlength="15" value="<?php echo e($profile['no_telepon']); ?>" autocomplete="tel" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" name="email" id="email" maxlength="100" value="<?php echo e($profile['email']); ?>" autocomplete="email" required>
                    </div>
                </div>

                <h2 class="form-section-title">Ubah password <span class="text-muted fw-normal">(opsional)</span></h2>
                <p class="form-help mb-3">Kosongkan bagian password jika tidak ingin mengubahnya. Password lama tidak pernah ditampilkan.</p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="password_current">Password saat ini</label>
                        <input class="form-control" type="password" name="password_current" id="password_current" autocomplete="current-password">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="password_new">Password baru</label>
                        <input class="form-control" type="password" name="password_new" id="password_new" minlength="8" autocomplete="new-password">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="password_confirm">Konfirmasi password baru</label>
                        <input class="form-control" type="password" name="password_confirm" id="password_confirm" minlength="8" autocomplete="new-password">
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3 mt-4">
                    <button class="button button--pink" type="submit">Simpan Profil</button>
                    <span class="form-help m-0">Email harus unik; nomor telepon menggunakan format Indonesia.</span>
                </div>
            </form>
        </section>
    <?php } ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
