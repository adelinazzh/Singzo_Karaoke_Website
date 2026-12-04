<?php

require_once __DIR__ . '/../includes/functions.php';
startAppSession();

if (isset($_SESSION['user_id'])) {
    redirectTo($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php');
}

$errorMessages = getFlash('register_errors');
$successMessage = getFlash('auth_success');
$oldValues = getFlash('register_old');
if (!is_array($oldValues)) {
    $oldValues = array();
}
$pageTitle = 'Daftar Akun';
require __DIR__ . '/../includes/header.php';
?>
<main class="auth-shell">
    <section class="auth-showcase">
        <a class="brand-lockup" href="<?php echo e(appUrl('index.php')); ?>">
            <span class="brand-lockup__icon"><i class="bi bi-mic-fill" aria-hidden="true"></i></span>
            <span>SINGZO <small>KARAOKE</small></span>
        </a>
        <div class="auth-showcase__copy">
            <span class="eyebrow">Buat momen jadi lebih seru</span>
            <h1>Satu akun,<br><span class="text-pink-soft">banyak cerita.</span></h1>
            <p>Daftar untuk membuat reservasi dan memantau statusnya dengan mudah.</p>
        </div>
        <img class="auth-showcase__art" src="<?php echo e(appUrl('assets/images/karaoke-hero.svg')); ?>" alt="">
        <div class="auth-showcase__note">Sing It. Feel It.</div>
    </section>
    <section class="auth-panel">
        <div class="auth-form-wrap">
            <h2>Buat akun pelanggan</h2>
            <p class="auth-intro">Isi data berikut untuk mulai reservasi.</p>
            <?php if ($successMessage) { ?><div class="alert alert-success" role="status" data-auto-dismiss><?php echo e($successMessage); ?></div><?php } ?>
            <?php if (is_array($errorMessages) && $errorMessages) { ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="auth-error-list">
                        <?php foreach ($errorMessages as $message) { ?><li><?php echo e($message); ?></li><?php } ?>
                    </ul>
                </div>
            <?php } ?>
            <form method="post" action="<?php echo e(appUrl('actions/auth_action.php')); ?>" novalidate>
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
                <div class="mb-3">
                    <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                    <input class="form-control" type="text" name="nama_lengkap" id="nama_lengkap" maxlength="100" placeholder="Adelina Nur Azizah" value="<?php echo e(isset($oldValues['nama_lengkap']) ? $oldValues['nama_lengkap'] : ''); ?>" autocomplete="name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" name="email" id="email" maxlength="100" placeholder="contoh@email.com" value="<?php echo e(isset($oldValues['email']) ? $oldValues['email'] : ''); ?>" autocomplete="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="no_telepon">Nomor telepon</label>
                    <input class="form-control" type="tel" name="no_telepon" id="no_telepon" maxlength="15" placeholder="08xxxxxxxxxx" value="<?php echo e(isset($oldValues['no_telepon']) ? $oldValues['no_telepon'] : ''); ?>" autocomplete="tel" required>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label" for="password">Password</label>
                        <div class="password-wrap">
                            <input class="form-control" type="password" name="password" id="password" placeholder="Min. 8 karakter" autocomplete="new-password" required>
                            <button class="password-toggle" type="button" data-toggle-password="password" aria-label="Tampilkan password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label" for="password_confirm">Konfirmasi</label>
                        <div class="password-wrap">
                            <input class="form-control" type="password" name="password_confirm" id="password_confirm" placeholder="Ulangi password" autocomplete="new-password" required>
                            <button class="password-toggle" type="button" data-toggle-password="password_confirm" aria-label="Tampilkan password"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>
                </div>
                <button class="button button--pink auth-submit" type="submit">Buat Akun <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="auth-switch">Sudah punya akun? <a href="<?php echo e(appUrl('auth/login.php')); ?>">Login</a></p>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
